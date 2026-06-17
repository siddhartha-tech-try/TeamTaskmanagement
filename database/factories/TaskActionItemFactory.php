<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskActionItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskActionItem>
 */
class TaskActionItemFactory extends Factory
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
            'title' => fake()->sentence(4),
            'is_completed' => false,
            'completed_by' => null,
            'completed_at' => null,
            'position' => 0,
        ];
    }

    public function completed(?User $user = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_completed' => true,
            'completed_by' => $user?->id ?? User::factory(),
            'completed_at' => now(),
        ]);
    }
}
