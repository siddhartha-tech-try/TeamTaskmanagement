<?php

namespace App\Services\Tasks;

use App\Events\TaskAssigned;
use App\Events\TaskChecklistCompleted;
use App\Models\Task;
use App\Models\TaskActionItem;
use App\Models\TaskStatusHistory;
use App\Models\User;
use App\Repositories\TaskRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

class TaskService
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly TaskAuditContext $auditContext,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Task>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        return $this->tasks->paginateForUser($user, $filters);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $creator, array $data): Task
    {
        $actionItems = Arr::pull($data, 'action_items', []);
        $assigneeIds = $this->normalizeAssigneeIds(
            Arr::pull($data, 'assignee_ids', []),
            (int) $data['assigned_to'],
        );

        return $this->auditContext->runAs(
            $creator,
            function () use ($creator, $data, $assigneeIds, $actionItems): Task {
                $task = $this->tasks->create([
                    ...$data,
                    'created_by' => $creator->id,
                ]);

                $this->syncActionItems($task, $actionItems);
                $this->syncAssignees(
                    task: $task,
                    actor: $creator,
                    assigneeIds: $assigneeIds,
                    excludedNotificationIds: [(int) $task->assigned_to],
                );

                return $task->refresh()->load(['assignedTo.roles', 'assignees.roles', 'createdBy.roles', 'actionItems.completedBy']);
            },
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Task $task, array $data): Task
    {
        if (! $actor->isAdmin() && ! $actor->isManager()) {
            $data = array_intersect_key($data, array_flip(['status']));
        }

        $actionItems = Arr::pull($data, 'action_items', null);
        $assigneeIds = null;

        if (array_key_exists('assignee_ids', $data)) {
            $primaryAssigneeId = (int) ($data['assigned_to'] ?? $task->assigned_to);
            $assigneeIds = $this->normalizeAssigneeIds(Arr::pull($data, 'assignee_ids'), $primaryAssigneeId);
        } elseif (array_key_exists('assigned_to', $data)) {
            $assigneeIds = [(int) $data['assigned_to']];
        }

        return $this->auditContext->runAs(
            $actor,
            function () use ($actor, $task, $data, $assigneeIds, $actionItems): Task {
                $updatedTask = $this->tasks->update($task, $data);

                if ($assigneeIds !== null) {
                    $this->syncAssignees(
                        task: $updatedTask,
                        actor: $actor,
                        assigneeIds: $assigneeIds,
                        excludedNotificationIds: [(int) $updatedTask->assigned_to],
                    );
                }

                if ($actionItems !== null) {
                    $this->syncActionItems($updatedTask, $actionItems);
                }

                return $updatedTask->refresh()->load(['assignedTo.roles', 'assignees.roles', 'createdBy.roles', 'actionItems.completedBy']);
            },
        );
    }

    public function updateActionItemCompletion(User $actor, Task $task, TaskActionItem $actionItem, bool $isCompleted): TaskActionItem
    {
        abort_unless($actionItem->task_id === $task->id, 404);

        $wasFullyCompleted = $this->hasCompletedChecklist($task);

        if ($actionItem->is_completed === $isCompleted) {
            return $actionItem->load('completedBy');
        }

        $actionItem->update([
            'is_completed' => $isCompleted,
            'completed_by' => $isCompleted ? $actor->id : null,
            'completed_at' => $isCompleted ? now() : null,
        ]);

        if (! $wasFullyCompleted && $isCompleted && $this->hasCompletedChecklist($task)) {
            TaskChecklistCompleted::dispatch(
                task: $task->refresh()->load('createdBy.roles'),
                completedBy: $actor->id,
                completedAt: now(),
            );
        }

        return $actionItem->refresh()->load('completedBy');
    }

    public function delete(Task $task): void
    {
        $this->tasks->delete($task);
    }

    /**
     * @return Collection<int, TaskStatusHistory>
     */
    public function history(Task $task): Collection
    {
        return $this->tasks->histories($task);
    }

    /**
     * @param  array<int, array<string, mixed>>  $actionItems
     */
    private function syncActionItems(Task $task, array $actionItems): void
    {
        $keptIds = [];

        foreach (array_values($actionItems) as $position => $itemData) {
            $title = trim((string) ($itemData['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $itemId = isset($itemData['id']) ? (int) $itemData['id'] : null;
            $actionItem = $itemId
                ? $task->actionItems()->whereKey($itemId)->first()
                : null;

            if ($actionItem) {
                $actionItem->update([
                    'title' => $title,
                    'position' => $position,
                ]);
            } else {
                $actionItem = $task->actionItems()->create([
                    'title' => $title,
                    'position' => $position,
                ]);
            }

            $keptIds[] = $actionItem->id;
        }

        $query = $task->actionItems();

        if ($keptIds === []) {
            $query->delete();

            return;
        }

        $query->whereNotIn('id', $keptIds)->delete();
    }

    private function hasCompletedChecklist(Task $task): bool
    {
        return $task->actionItems()->exists()
            && ! $task->actionItems()->where('is_completed', false)->exists();
    }

    /**
     * @param  array<int, int|string>  $assigneeIds
     * @return list<int>
     */
    private function normalizeAssigneeIds(array $assigneeIds, int $primaryAssigneeId): array
    {
        $assigneeIds[] = $primaryAssigneeId;

        return array_values(array_unique(array_map('intval', $assigneeIds)));
    }

    /**
     * @param  list<int>  $assigneeIds
     * @param  list<int>  $excludedNotificationIds
     */
    private function syncAssignees(Task $task, User $actor, array $assigneeIds, array $excludedNotificationIds = []): void
    {
        $existingAssigneeIds = $task->assignees()
            ->pluck('users.id')
            ->map(fn (int|string $id): int => (int) $id)
            ->all();

        $syncPayload = [];

        foreach ($assigneeIds as $assigneeId) {
            $syncPayload[$assigneeId] = ['assigned_by' => $actor->id];
        }

        $task->assignees()->sync($syncPayload);

        $newAssigneeIds = array_values(array_diff(
            $assigneeIds,
            $existingAssigneeIds,
            $excludedNotificationIds,
        ));

        if ($newAssigneeIds === []) {
            return;
        }

        User::query()
            ->whereIn('id', $newAssigneeIds)
            ->get()
            ->each(fn (User $assignee) => TaskAssigned::dispatch(
                task: $task,
                assignedTo: $assignee,
                assignedBy: $actor->id,
                assignedAt: now(),
            ));
    }
}
