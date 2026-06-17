<?php

namespace App\Repositories;

use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class TaskRepository
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Task>
     */
    public function paginateForUser(User $user, array $filters): LengthAwarePaginator
    {
        $query = Task::query()
            ->with(['assignedTo.roles', 'assignees.roles', 'createdBy.roles', 'actionItems.completedBy'])
            ->latest('id');

        if (! $user->isAdmin() && ! $user->isManager()) {
            $query->where(function (Builder $query) use ($user): void {
                $query
                    ->where('assigned_to', $user->id)
                    ->orWhereHas('assignees', fn (Builder $query) => $query->where('users.id', $user->id));
            });
        }

        $this->applyFilters($query, $filters);

        return $query->paginate((int) ($filters['per_page'] ?? 15));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Task
    {
        return Task::query()
            ->create($data)
            ->refresh()
            ->load(['assignedTo.roles', 'assignees.roles', 'createdBy.roles', 'actionItems.completedBy']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Task $task, array $data): Task
    {
        $task->update($data);

        return $task->refresh()->load(['assignedTo.roles', 'assignees.roles', 'createdBy.roles', 'actionItems.completedBy']);
    }

    public function delete(Task $task): void
    {
        $task->delete();
    }

    /**
     * @return Collection<int, TaskStatusHistory>
     */
    public function histories(Task $task): Collection
    {
        return $task->statusHistories()
            ->with('changedBy.roles')
            ->latest('changed_at')
            ->get();
    }

    /**
     * @param  Builder<Task>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $query
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn (Builder $query, string $priority) => $query->where('priority', $priority))
            ->when($filters['assigned_to'] ?? null, function (Builder $query, int $userId): void {
                $query->where(function (Builder $query) use ($userId): void {
                    $query
                        ->where('assigned_to', $userId)
                        ->orWhereHas('assignees', fn (Builder $query) => $query->where('users.id', $userId));
                });
            })
            ->when($filters['created_by'] ?? null, fn (Builder $query, int $userId) => $query->where('created_by', $userId))
            ->when($filters['due_date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('due_date', $date))
            ->when($filters['due_before'] ?? null, fn (Builder $query, string $date) => $query->whereDate('due_date', '<=', $date))
            ->when($filters['due_after'] ?? null, fn (Builder $query, string $date) => $query->whereDate('due_date', '>=', $date))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            });
    }
}
