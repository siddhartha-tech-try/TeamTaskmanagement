<?php

namespace App\Listeners;

use App\Events\TaskAssigned;
use App\Notifications\TaskAssignedNotification;

class SendTaskAssignedNotification
{
    public function handle(TaskAssigned $event): void
    {
        $event->assignedTo->notify(
            new TaskAssignedNotification(
                task: $event->task,
                assignedBy: $event->assignedBy,
            ),
        );
    }
}
