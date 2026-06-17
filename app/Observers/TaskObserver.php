<?php

namespace App\Observers;

use App\Enums\TaskStatus;
use App\Events\TaskAssigned;
use App\Events\TaskStatusChanged;
use App\Models\Task;
use App\Services\Tasks\TaskAuditContext;

class TaskObserver
{
    public function __construct(private readonly TaskAuditContext $auditContext) {}

    public function created(Task $task): void
    {
        $this->dispatchTaskAssigned($task);
    }

    public function updated(Task $task): void
    {
        if ($task->wasChanged('assigned_to')) {
            $this->dispatchTaskAssigned($task);
        }

        if ($task->wasChanged('status')) {
            $this->dispatchTaskStatusChanged($task);
        }
    }

    private function dispatchTaskAssigned(Task $task): void
    {
        $actorId = $this->auditContext->actorId();

        if (! $actorId) {
            return;
        }

        $assignee = $task->assignedTo;

        if (! $assignee) {
            return;
        }

        TaskAssigned::dispatch(
            task: $task,
            assignedTo: $assignee,
            assignedBy: $actorId,
            assignedAt: now(),
        );
    }

    private function dispatchTaskStatusChanged(Task $task): void
    {
        $actorId = $this->auditContext->actorId();

        if (! $actorId) {
            return;
        }

        TaskStatusChanged::dispatch(
            task: $task,
            changedBy: $actorId,
            oldStatus: TaskStatus::tryFrom((string) $task->getRawOriginal('status')),
            newStatus: $task->status,
            changedAt: now(),
        );
    }
}
