<?php

namespace App\Events;

use App\Models\Task;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class TaskChecklistCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Task $task,
        public readonly int $completedBy,
        public readonly Carbon $completedAt,
    ) {}
}
