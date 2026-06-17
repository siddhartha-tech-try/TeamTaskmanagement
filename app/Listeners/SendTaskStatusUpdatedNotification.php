<?php

namespace App\Listeners;

use App\Events\TaskStatusChanged;
use App\Notifications\TaskStatusUpdatedNotification;

class SendTaskStatusUpdatedNotification
{
    public function handle(TaskStatusChanged $event): void
    {
        $event->task->assignedTo?->notify(
            new TaskStatusUpdatedNotification(
                task: $event->task,
                changedBy: $event->changedBy,
                oldStatus: $event->oldStatus,
                newStatus: $event->newStatus,
            ),
        );
    }
}
