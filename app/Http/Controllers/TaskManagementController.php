<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Http\Requests\Api\StoreTaskRequest;
use App\Http\Requests\Api\UpdateTaskRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\Tasks\TaskService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TaskManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->validate([
            'status' => ['sometimes', 'string', Rule::in(TaskStatus::values())],
            'priority' => ['sometimes', 'string', Rule::in(TaskPriority::values())],
            'search' => ['sometimes', 'string', 'max:255'],
        ]);

        $tasks = $this->visibleTasks($user)
            ->with(['assignedTo.roles', 'assignees.roles', 'createdBy.roles', 'actionItems.completedBy'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn (Builder $query, string $priority) => $query->where('priority', $priority))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('tasks/index', [
            'tasks' => [
                'data' => $this->taskRows($tasks->items()),
                'meta' => [
                    'current_page' => $tasks->currentPage(),
                    'from' => $tasks->firstItem(),
                    'last_page' => $tasks->lastPage(),
                    'path' => $tasks->path(),
                    'per_page' => $tasks->perPage(),
                    'to' => $tasks->lastItem(),
                    'total' => $tasks->total(),
                ],
                'links' => [
                    'prev' => $tasks->previousPageUrl(),
                    'next' => $tasks->nextPageUrl(),
                ],
            ],
            'filters' => [
                'status' => $filters['status'] ?? null,
                'priority' => $filters['priority'] ?? null,
                'search' => $filters['search'] ?? '',
            ],
            'statusOptions' => TaskStatus::values(),
            'priorityOptions' => TaskPriority::values(),
            'canCreateTasks' => $user->can('create', Task::class),
            'canManageTasks' => $user->isAdmin() || $user->isManager(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Task::class);

        return Inertia::render('tasks/create', [
            'assignees' => $this->approvedEmployeeRows(),
            'priorityOptions' => TaskPriority::values(),
            'statusOptions' => TaskStatus::values(),
        ]);
    }

    public function store(StoreTaskRequest $request, TaskService $tasks): RedirectResponse
    {
        $task = $tasks->create($request->user(), $request->validated());

        return redirect()->route('tasks.show', $task);
    }

    public function show(Request $request, Task $task): Response
    {
        $this->authorize('view', $task);

        return Inertia::render('tasks/show', [
            'task' => $this->taskPayload($task->load([
                'assignedTo.roles',
                'assignees.roles',
                'createdBy.roles',
                'actionItems.completedBy',
                'statusHistories.changedBy.roles',
            ])),
            'canManageTasks' => $request->user()->isAdmin() || $request->user()->isManager(),
            'canUpdateChecklist' => $request->user()->can('updateActionItem', $task),
        ]);
    }

    public function edit(Request $request, Task $task): Response
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isManager(), 403);

        $this->authorize('update', $task);

        return Inertia::render('tasks/edit', [
            'task' => $this->taskPayload($task->load(['assignedTo.roles', 'assignees.roles', 'createdBy.roles', 'actionItems.completedBy'])),
            'assignees' => $this->approvedEmployeeRows(),
            'priorityOptions' => TaskPriority::values(),
            'statusOptions' => TaskStatus::values(),
        ]);
    }

    public function update(UpdateTaskRequest $request, Task $task, TaskService $tasks): RedirectResponse
    {
        $tasks->update($request->user(), $task, $request->validated());

        return redirect()->route('tasks.index');
    }

    public function destroy(Request $request, Task $task, TaskService $tasks): RedirectResponse
    {
        $this->authorize('delete', $task);

        $tasks->delete($task);

        return redirect()->route('tasks.index');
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
     * @param  array<int, Task>  $tasks
     * @return array<int, array<string, mixed>>
     */
    private function taskRows(array $tasks): array
    {
        return array_map(
            static fn (Task $task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'priority' => $task->priority->value,
                'status' => $task->status->value,
                'due_date' => $task->due_date?->toDateString(),
                'assigned_to' => [
                    'id' => $task->assignedTo?->id,
                    'name' => $task->assignedTo?->name,
                    'email' => $task->assignedTo?->email,
                ],
                'assignees' => $task->assignees
                    ->map(fn (User $user): array => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ])
                    ->values(),
                'action_items_count' => $task->actionItems->count(),
                'action_items_completed_count' => $task->actionItems
                    ->where('is_completed', true)
                    ->count(),
                'created_by' => [
                    'id' => $task->createdBy?->id,
                    'name' => $task->createdBy?->name,
                ],
                'created_at' => $task->created_at?->toISOString(),
                'updated_at' => $task->updated_at?->toISOString(),
            ],
            $tasks,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function approvedEmployeeRows(): array
    {
        return User::query()
            ->role(UserRole::Employee->value, UserRole::guardName())
            ->where('is_approved', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function taskPayload(Task $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'priority' => $task->priority->value,
            'status' => $task->status->value,
            'due_date' => $task->due_date?->toDateString(),
            'assigned_to' => [
                'id' => $task->assignedTo?->id,
                'name' => $task->assignedTo?->name,
                'email' => $task->assignedTo?->email,
            ],
            'assignees' => $task->assignees
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ])
                ->values(),
            'action_items' => $task->actionItems
                ->map(fn ($actionItem): array => [
                    'id' => $actionItem->id,
                    'title' => $actionItem->title,
                    'is_completed' => $actionItem->is_completed,
                    'completed_at' => $actionItem->completed_at?->toISOString(),
                    'completed_by' => [
                        'id' => $actionItem->completedBy?->id,
                        'name' => $actionItem->completedBy?->name,
                        'email' => $actionItem->completedBy?->email,
                    ],
                ])
                ->values(),
            'created_by' => [
                'id' => $task->createdBy?->id,
                'name' => $task->createdBy?->name,
                'email' => $task->createdBy?->email,
            ],
            'status_histories' => $task->statusHistories
                ->map(fn ($history): array => [
                    'id' => $history->id,
                    'old_status' => $history->old_status?->value,
                    'new_status' => $history->new_status->value,
                    'changed_at' => $history->changed_at?->toISOString(),
                    'changed_by' => [
                        'id' => $history->changedBy?->id,
                        'name' => $history->changedBy?->name,
                        'email' => $history->changedBy?->email,
                    ],
                ])
                ->values(),
            'created_at' => $task->created_at?->toISOString(),
            'updated_at' => $task->updated_at?->toISOString(),
        ];
    }
}
