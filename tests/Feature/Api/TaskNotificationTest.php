<?php

namespace Tests\Feature\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskActionItem;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskChecklistCompletedNotification;
use App\Notifications\TaskStatusUpdatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_assignment_sends_a_queued_notification_to_assignee(): void
    {
        Notification::fake();

        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();

        Sanctum::actingAs($manager);

        $this->postJson('/api/v1/tasks', [
            'title' => 'Prepare weekly summary',
            'description' => 'Summarize the current project status.',
            'priority' => TaskPriority::Medium->value,
            'due_date' => now()->addWeek()->toDateString(),
            'assigned_to' => $employee->id,
        ])->assertCreated();

        Notification::assertSentTo(
            $employee,
            TaskAssignedNotification::class,
            fn (TaskAssignedNotification $notification): bool => $notification instanceof ShouldQueue
                && $notification->assignedBy === $manager->id
                && $notification->task->title === 'Prepare weekly summary',
        );
    }

    public function test_task_assignment_notifies_additional_assignees(): void
    {
        Notification::fake();

        $manager = User::factory()->manager()->create();
        $primaryAssignee = User::factory()->employee()->create();
        $additionalAssignee = User::factory()->employee()->create();

        Sanctum::actingAs($manager);

        $this->postJson('/api/v1/tasks', [
            'title' => 'Coordinate rollout',
            'description' => 'Work across multiple assignees.',
            'priority' => TaskPriority::High->value,
            'due_date' => now()->addWeek()->toDateString(),
            'assigned_to' => $primaryAssignee->id,
            'assignee_ids' => [$primaryAssignee->id, $additionalAssignee->id],
        ])->assertCreated();

        Notification::assertSentTo($primaryAssignee, TaskAssignedNotification::class);
        Notification::assertSentTo($additionalAssignee, TaskAssignedNotification::class);
    }

    public function test_task_reassignment_notifies_new_assignee(): void
    {
        Notification::fake();

        $manager = User::factory()->manager()->create();
        $originalAssignee = User::factory()->employee()->create();
        $newAssignee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($originalAssignee)->create();

        Sanctum::actingAs($manager);

        $this->patchJson("/api/v1/tasks/{$task->id}", [
            'assigned_to' => $newAssignee->id,
        ])->assertOk();

        Notification::assertSentTo($newAssignee, TaskAssignedNotification::class);
        Notification::assertNotSentTo($originalAssignee, TaskAssignedNotification::class);
    }

    public function test_status_update_sends_a_queued_notification_to_assignee(): void
    {
        Notification::fake();

        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($employee)->status(TaskStatus::Pending)->create();

        Sanctum::actingAs($manager);

        $this->patchJson("/api/v1/tasks/{$task->id}", [
            'status' => TaskStatus::InProgress->value,
        ])->assertOk();

        Notification::assertSentTo(
            $employee,
            TaskStatusUpdatedNotification::class,
            fn (TaskStatusUpdatedNotification $notification): bool => $notification instanceof ShouldQueue
                && $notification->changedBy === $manager->id
                && $notification->oldStatus === TaskStatus::Pending
                && $notification->newStatus === TaskStatus::InProgress,
        );
    }

    public function test_non_status_update_does_not_send_status_notification(): void
    {
        Notification::fake();

        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($employee)->status(TaskStatus::Pending)->create();

        Sanctum::actingAs($manager);

        $this->patchJson("/api/v1/tasks/{$task->id}", [
            'title' => 'Updated title only',
        ])->assertOk();

        Notification::assertNotSentTo($employee, TaskStatusUpdatedNotification::class);
    }

    public function test_completing_all_action_items_notifies_task_manager(): void
    {
        Notification::fake();

        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()
            ->createdBy($manager)
            ->assignedTo($employee)
            ->create();
        TaskActionItem::factory()
            ->for($task)
            ->completed($employee)
            ->create([
                'title' => 'Already done',
            ]);
        $remainingItem = TaskActionItem::factory()
            ->for($task)
            ->create([
                'title' => 'Final item',
            ]);

        Sanctum::actingAs($employee);

        $this->patchJson("/api/v1/tasks/{$task->id}/action-items/{$remainingItem->id}", [
            'is_completed' => true,
        ])->assertOk();

        Notification::assertSentTo(
            $manager,
            TaskChecklistCompletedNotification::class,
            fn (TaskChecklistCompletedNotification $notification): bool => $notification instanceof ShouldQueue
                && $notification->completedBy === $employee->id
                && $notification->task->is($task),
        );
    }
}
