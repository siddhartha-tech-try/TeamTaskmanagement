<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskStatusHistory>
 */
class TaskStatusHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'changed_by' => User::factory(),
            'old_status' => TaskStatus::Pending->value,
            'new_status' => TaskStatus::InProgress->value,
            'changed_at' => now(),
        ];
    }

    public function transition(?TaskStatus $oldStatus, TaskStatus $newStatus): static
    {
        return $this->state(fn (array $attributes) => [
            'old_status' => $oldStatus?->value,
            'new_status' => $newStatus->value,
        ]);
    }
}
