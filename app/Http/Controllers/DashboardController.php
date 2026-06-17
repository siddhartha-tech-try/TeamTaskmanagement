<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user()->loadMissing('roles');
        $tasks = $this->visibleTasks($user);

        return Inertia::render('dashboard', [
            'role' => $this->primaryRole($user),
            'summary' => [
                'total_tasks' => (clone $tasks)->count(),
                'pending_tasks' => (clone $tasks)->where('status', TaskStatus::Pending->value)->count(),
                'in_progress_tasks' => (clone $tasks)->where('status', TaskStatus::InProgress->value)->count(),
                'completed_tasks' => (clone $tasks)->where('status', TaskStatus::Completed->value)->count(),
                'overdue_tasks' => $this->overdueTasks(clone $tasks)->count(),
                'due_this_week' => (clone $tasks)
                    ->where('status', '!=', TaskStatus::Completed->value)
                    ->whereBetween('due_date', [now()->toDateString(), now()->addDays(7)->toDateString()])
                    ->count(),
                'pending_users' => $user->isAdmin()
                    ? User::query()->where('is_approved', false)->count()
                    : null,
                'active_users' => $user->isAdmin()
                    ? User::query()->where('is_approved', true)->count()
                    : null,
            ],
            'recentTasks' => $this->taskRows(
                (clone $tasks)
                    ->with(['assignedTo.roles', 'assignees.roles', 'createdBy.roles'])
                    ->latest('updated_at')
                    ->limit(6)
                    ->get(),
            ),
            'dueSoonTasks' => $this->taskRows(
                (clone $tasks)
                    ->with(['assignedTo.roles', 'assignees.roles', 'createdBy.roles'])
                    ->where('status', '!=', TaskStatus::Completed->value)
                    ->whereDate('due_date', '>=', now()->toDateString())
                    ->orderBy('due_date')
                    ->limit(5)
                    ->get(),
            ),
            'pendingUsers' => $user->isAdmin()
                ? User::query()
                    ->where('is_approved', false)
                    ->oldest()
                    ->limit(5)
                    ->get(['id', 'name', 'email', 'created_at'])
                    ->map(fn (User $pendingUser): array => [
                        'id' => $pendingUser->id,
                        'name' => $pendingUser->name,
                        'email' => $pendingUser->email,
                        'created_at' => $pendingUser->created_at?->toFormattedDateString(),
                    ])
                    ->values()
                : [],
        ]);
    }

    /**
     * @return Builder<Task>
     */
    private function visibleTasks(User $user): Builder
    {
        $query = Task::query();

        if (! $user->isAdmin() && ! $user->isManager()) {
            $query->where(function (Builder $query) use ($user): void {
                $query
                    ->where('assigned_to', $user->id)
                    ->orWhereHas('assignees', fn (Builder $query) => $query->where('users.id', $user->id));
            });
        }

        return $query;
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    private function overdueTasks(Builder $query): Builder
    {
        return $query
            ->where('status', '!=', TaskStatus::Completed->value)
            ->whereDate('due_date', '<', now()->toDateString());
    }

    /**
     * @param  iterable<Task>  $tasks
     * @return array<int, array<string, mixed>>
     */
    private function taskRows(iterable $tasks): array
    {
        $rows = [];

        foreach ($tasks as $task) {
            $rows[] = [
                'id' => $task->id,
                'title' => $task->title,
                'priority' => $task->priority->value,
                'status' => $task->status->value,
                'due_date' => $task->due_date?->toDateString(),
                'assigned_to' => [
                    'id' => $task->assignedTo?->id,
                    'name' => $task->assignedTo?->name,
                ],
                'assignees' => $task->assignees
                    ->map(fn (User $user): array => [
                        'id' => $user->id,
                        'name' => $user->name,
                    ])
                    ->values(),
                'created_by' => [
                    'id' => $task->createdBy?->id,
                    'name' => $task->createdBy?->name,
                ],
            ];
        }

        return $rows;
    }

    private function primaryRole(User $user): string
    {
        if ($user->isAdmin()) {
            return UserRole::Admin->value;
        }

        if ($user->isManager()) {
            return UserRole::Manager->value;
        }

        return UserRole::Employee->value;
    }
}
