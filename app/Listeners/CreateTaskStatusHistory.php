<?php

namespace App\Listeners;

use App\Events\TaskStatusChanged;
use App\Models\TaskStatusHistory;

class CreateTaskStatusHistory
{
    public function handle(TaskStatusChanged $event): void
    {
        TaskStatusHistory::query()->create([
            'task_id' => $event->task->id,
            'changed_by' => $event->changedBy,
            'old_status' => $event->oldStatus?->value,
            'new_status' => $event->newStatus->value,
            'changed_at' => $event->changedAt,
        ]);
    }
}
