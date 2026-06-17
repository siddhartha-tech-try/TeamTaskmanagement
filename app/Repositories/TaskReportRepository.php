<?php

namespace App\Repositories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;

class TaskReportRepository
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function taskReport(array $filters): array
    {
        return [
            'generated_at' => now()->toISOString(),
            'filters' => $filters,
            'summary' => $this->summary($filters),
            'by_status' => $this->countsByStatus($filters),
            'by_priority' => $this->countsByPriority($filters),
            'workload' => $this->workload($filters),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    private function summary(array $filters): array
    {
        return [
            'total' => $this->taskCount($filters),
            'pending' => $this->taskCount(
                $filters,
                fn (Builder $query) => $query->where('status', TaskStatus::Pending->value),
            ),
            'in_progress' => $this->taskCount(
                $filters,
                fn (Builder $query) => $query->where('status', TaskStatus::InProgress->value),
            ),
            'completed' => $this->taskCount(
                $filters,
                fn (Builder $query) => $query->where('status', TaskStatus::Completed->value),
            ),
            'overdue' => $this->taskCount(
                $filters,
                fn (Builder $query) => $this->overdueConstraint($query),
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    private function countsByStatus(array $filters): array
    {
        $counts = [];

        foreach (TaskStatus::cases() as $status) {
            $counts[$status->value] = $this->taskCount(
                $filters,
                fn (Builder $query) => $query->where('status', $status->value),
            );
        }

        return $counts;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    private function countsByPriority(array $filters): array
    {
        $counts = [];

        foreach (TaskPriority::cases() as $priority) {
            $counts[$priority->value] = $this->taskCount(
                $filters,
                fn (Builder $query) => $query->where('priority', $priority->value),
            );
        }

        return $counts;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    private function workload(array $filters): array
    {
        $query = User::query();

        if ($filters['assigned_to'] ?? null) {
            $query->whereKey((int) $filters['assigned_to']);
        }

        return $query
            ->where(function (Builder $query) use ($filters): void {
                $query
                    ->whereHas('assignedTasks', fn (Builder $query) => $this->applyFilters($query, $filters))
                    ->orWhereHas('taskAssignments', fn (Builder $query) => $this->applyFilters($query, $filters));
            })
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'assigned_total' => $this->assignedTaskCount($user, $filters),
                'pending_total' => $this->assignedTaskCount(
                    $user,
                    $filters,
                    fn (Builder $query) => $query->where('status', TaskStatus::Pending->value),
                ),
                'in_progress_total' => $this->assignedTaskCount(
                    $user,
                    $filters,
                    fn (Builder $query) => $query->where('status', TaskStatus::InProgress->value),
                ),
                'completed_total' => $this->assignedTaskCount(
                    $user,
                    $filters,
                    fn (Builder $query) => $query->where('status', TaskStatus::Completed->value),
                ),
                'overdue_total' => $this->assignedTaskCount(
                    $user,
                    $filters,
                    fn (Builder $query) => $this->overdueConstraint($query),
                ),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function taskCount(array $filters, ?Closure $constraint = null): int
    {
        $query = Task::query();

        $this->applyFilters($query, $filters);

        if ($constraint) {
            $constraint($query);
        }

        return $query->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function assignedTaskCount(User $user, array $filters, ?Closure $constraint = null): int
    {
        $query = Task::query()
            ->where(function (Builder $query) use ($user): void {
                $query
                    ->where('assigned_to', $user->id)
                    ->orWhereHas('assignees', fn (Builder $query) => $query->where('users.id', $user->id));
            });

        $this->applyFilters($query, $filters);

        if ($constraint) {
            $constraint($query);
        }

        return $query->distinct('tasks.id')->count('tasks.id');
    }

    /**
     * @param  Builder<Task>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $query
            ->when($filters['assigned_to'] ?? null, function (Builder $query, int $userId): void {
                $query->where(function (Builder $query) use ($userId): void {
                    $query
                        ->where('assigned_to', $userId)
                        ->orWhereHas('assignees', fn (Builder $query) => $query->where('users.id', $userId));
                });
            })
            ->when($filters['created_by'] ?? null, fn (Builder $query, int $userId) => $query->where('created_by', $userId))
            ->when($filters['due_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('due_date', '>=', $date))
            ->when($filters['due_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('due_date', '<=', $date));
    }

    /**
     * @param  Builder<Task>  $query
     */
    private function overdueConstraint(Builder $query): void
    {
        $query
            ->whereDate('due_date', '<', today())
            ->where('status', '!=', TaskStatus::Completed->value);
    }
}
