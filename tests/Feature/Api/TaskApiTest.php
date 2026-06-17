<?php

namespace Tests\Feature\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Events\TaskStatusChanged;
use App\Models\Task;
use App\Models\TaskActionItem;
use App\Models\TaskStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_a_task(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();

        Sanctum::actingAs($manager);

        $response = $this->postJson('/api/v1/tasks', [
            'title' => 'Prepare monthly report',
            'description' => 'Collect department updates and prepare the summary.',
            'priority' => TaskPriority::High->value,
            'status' => TaskStatus::Pending->value,
            'due_date' => now()->addWeek()->toDateString(),
            'assigned_to' => $employee->id,
            'action_items' => [
                ['title' => 'Collect department updates'],
                ['title' => 'Draft summary'],
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.title', 'Prepare monthly report')
            ->assertJsonPath('data.priority', TaskPriority::High->value)
            ->assertJsonPath('data.status', TaskStatus::Pending->value)
            ->assertJsonPath('data.assigned_to.id', $employee->id)
            ->assertJsonPath('data.created_by.id', $manager->id)
            ->assertJsonPath('data.action_items.0.title', 'Collect department updates')
            ->assertJsonPath('data.action_items.1.title', 'Draft summary');

        $this->assertDatabaseHas('tasks', [
            'title' => 'Prepare monthly report',
            'assigned_to' => $employee->id,
            'created_by' => $manager->id,
        ]);
        $this->assertDatabaseHas('task_action_items', [
            'title' => 'Collect department updates',
            'position' => 0,
        ]);
    }

    public function test_employee_cannot_create_a_task(): void
    {
        $employee = User::factory()->employee()->create();

        Sanctum::actingAs($employee);

        $this->postJson('/api/v1/tasks', [
            'title' => 'Unauthorized task',
            'priority' => TaskPriority::Low->value,
            'due_date' => now()->addDay()->toDateString(),
            'assigned_to' => $employee->id,
        ])->assertForbidden();
    }

    public function test_employee_can_only_list_assigned_tasks(): void
    {
        $employee = User::factory()->employee()->create();
        $otherEmployee = User::factory()->employee()->create();

        $assignedTask = Task::factory()
            ->assignedTo($employee)
            ->create(['title' => 'Visible task']);

        Task::factory()
            ->assignedTo($otherEmployee)
            ->create(['title' => 'Hidden task']);

        Sanctum::actingAs($employee);

        $response = $this->getJson('/api/v1/tasks');

        $response
            ->assertOk()
            ->assertJsonPath('data.0.id', $assignedTask->id)
            ->assertJsonMissing(['title' => 'Hidden task']);
    }

    public function test_manager_can_filter_tasks(): void
    {
        $manager = User::factory()->manager()->create();

        Task::factory()
            ->priority(TaskPriority::High)
            ->status(TaskStatus::InProgress)
            ->create(['title' => 'Urgent launch task']);

        Task::factory()
            ->priority(TaskPriority::Low)
            ->status(TaskStatus::Pending)
            ->create(['title' => 'Routine cleanup task']);

        Sanctum::actingAs($manager);

        $response = $this->getJson('/api/v1/tasks?priority=high&status=in-progress&search=launch');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Urgent launch task');
    }

    public function test_employee_can_view_assigned_task_but_not_unassigned_task(): void
    {
        $employee = User::factory()->employee()->create();
        $otherEmployee = User::factory()->employee()->create();

        $assignedTask = Task::factory()->assignedTo($employee)->create();
        $hiddenTask = Task::factory()->assignedTo($otherEmployee)->create();

        Sanctum::actingAs($employee);

        $this->getJson("/api/v1/tasks/{$assignedTask->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $assignedTask->id);

        $this->getJson("/api/v1/tasks/{$hiddenTask->id}")
            ->assertForbidden();
    }

    public function test_employee_can_access_task_when_added_as_additional_assignee(): void
    {
        $manager = User::factory()->manager()->create();
        $primaryAssignee = User::factory()->employee()->create();
        $additionalAssignee = User::factory()->employee()->create();
        $task = Task::factory()
            ->assignedTo($primaryAssignee)
            ->createdBy($manager)
            ->create([
                'title' => 'Shared API task',
            ]);

        $task->assignees()->sync([
            $primaryAssignee->id => ['assigned_by' => $manager->id],
            $additionalAssignee->id => ['assigned_by' => $manager->id],
        ]);

        Sanctum::actingAs($additionalAssignee);

        $this->getJson('/api/v1/tasks')
            ->assertOk()
            ->assertJsonPath('data.0.id', $task->id)
            ->assertJsonPath('data.0.title', 'Shared API task');

        $this->getJson("/api/v1/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $task->id);
    }

    public function test_manager_can_update_task_details(): void
    {
        $manager = User::factory()->manager()->create();
        $task = Task::factory()->create();

        Sanctum::actingAs($manager);

        $this->patchJson("/api/v1/tasks/{$task->id}", [
            'title' => 'Updated task title',
            'priority' => TaskPriority::Medium->value,
            'status' => TaskStatus::Completed->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated task title')
            ->assertJsonPath('data.status', TaskStatus::Completed->value);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated task title',
            'status' => TaskStatus::Completed->value,
        ]);

        $this->assertDatabaseHas('task_status_histories', [
            'task_id' => $task->id,
            'changed_by' => $manager->id,
            'old_status' => TaskStatus::Pending->value,
            'new_status' => TaskStatus::Completed->value,
        ]);
    }

    public function test_employee_can_update_only_status_on_assigned_task(): void
    {
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($employee)->create([
            'title' => 'Original task title',
            'status' => TaskStatus::Pending->value,
        ]);

        Sanctum::actingAs($employee);

        $this->patchJson("/api/v1/tasks/{$task->id}", [
            'status' => TaskStatus::InProgress->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', TaskStatus::InProgress->value);

        $this->patchJson("/api/v1/tasks/{$task->id}", [
            'title' => 'Employee should not change this',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Original task title',
            'status' => TaskStatus::InProgress->value,
        ]);

        $this->assertDatabaseHas('task_status_histories', [
            'task_id' => $task->id,
            'changed_by' => $employee->id,
            'old_status' => TaskStatus::Pending->value,
            'new_status' => TaskStatus::InProgress->value,
        ]);
    }

    public function test_manager_can_update_task_action_items(): void
    {
        $manager = User::factory()->manager()->create();
        $task = Task::factory()->create();
        $existingItem = TaskActionItem::factory()
            ->for($task)
            ->create([
                'title' => 'Original item',
                'position' => 0,
            ]);

        Sanctum::actingAs($manager);

        $this->patchJson("/api/v1/tasks/{$task->id}", [
            'action_items' => [
                [
                    'id' => $existingItem->id,
                    'title' => 'Updated item',
                ],
                [
                    'title' => 'New item',
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.action_items.0.title', 'Updated item')
            ->assertJsonPath('data.action_items.1.title', 'New item');

        $this->assertDatabaseHas('task_action_items', [
            'id' => $existingItem->id,
            'title' => 'Updated item',
            'position' => 0,
        ]);
        $this->assertDatabaseHas('task_action_items', [
            'task_id' => $task->id,
            'title' => 'New item',
            'position' => 1,
        ]);
    }

    public function test_employee_can_complete_assigned_task_action_item(): void
    {
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($employee)->create();
        $actionItem = TaskActionItem::factory()
            ->for($task)
            ->create([
                'title' => 'Finish draft',
            ]);

        Sanctum::actingAs($employee);

        $this->patchJson("/api/v1/tasks/{$task->id}/action-items/{$actionItem->id}", [
            'is_completed' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.is_completed', true)
            ->assertJsonPath('data.completed_by.id', $employee->id);

        $this->assertDatabaseHas('task_action_items', [
            'id' => $actionItem->id,
            'is_completed' => true,
            'completed_by' => $employee->id,
        ]);
    }

    public function test_employee_cannot_complete_unassigned_task_action_item(): void
    {
        $employee = User::factory()->employee()->create();
        $otherEmployee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($otherEmployee)->create();
        $actionItem = TaskActionItem::factory()->for($task)->create();

        Sanctum::actingAs($employee);

        $this->patchJson("/api/v1/tasks/{$task->id}/action-items/{$actionItem->id}", [
            'is_completed' => true,
        ])->assertForbidden();
    }

    public function test_updating_task_without_status_change_does_not_create_history(): void
    {
        $manager = User::factory()->manager()->create();
        $task = Task::factory()->status(TaskStatus::Pending)->create([
            'title' => 'Original title',
        ]);

        Sanctum::actingAs($manager);

        $this->patchJson("/api/v1/tasks/{$task->id}", [
            'title' => 'Updated title',
        ])->assertOk();

        $this->assertDatabaseCount('task_status_histories', 0);
    }

    public function test_status_update_dispatches_status_changed_event(): void
    {
        Event::fake([TaskStatusChanged::class]);

        $manager = User::factory()->manager()->create();
        $task = Task::factory()->status(TaskStatus::Pending)->create();

        Sanctum::actingAs($manager);

        $this->patchJson("/api/v1/tasks/{$task->id}", [
            'status' => TaskStatus::InProgress->value,
        ])->assertOk();

        Event::assertDispatched(
            TaskStatusChanged::class,
            fn (TaskStatusChanged $event): bool => $event->task->is($task)
                && $event->changedBy === $manager->id
                && $event->oldStatus === TaskStatus::Pending
                && $event->newStatus === TaskStatus::InProgress,
        );
    }

    public function test_manager_can_delete_task_and_employee_cannot(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $managerTask = Task::factory()->create();
        $employeeTask = Task::factory()->assignedTo($employee)->create();

        Sanctum::actingAs($employee);

        $this->deleteJson("/api/v1/tasks/{$employeeTask->id}")
            ->assertForbidden();

        Sanctum::actingAs($manager);

        $this->deleteJson("/api/v1/tasks/{$managerTask->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('tasks', ['id' => $managerTask->id]);
        $this->assertDatabaseHas('tasks', ['id' => $employeeTask->id]);
    }

    public function test_task_history_endpoint_returns_history_for_visible_task(): void
    {
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($employee)->create();

        TaskStatusHistory::factory()
            ->for($task)
            ->for($employee, 'changedBy')
            ->transition(TaskStatus::Pending, TaskStatus::InProgress)
            ->create();

        Sanctum::actingAs($employee);

        $this->getJson("/api/v1/tasks/{$task->id}/history")
            ->assertOk()
            ->assertJsonPath('data.0.task_id', $task->id)
            ->assertJsonPath('data.0.old_status', TaskStatus::Pending->value)
            ->assertJsonPath('data.0.new_status', TaskStatus::InProgress->value)
            ->assertJsonPath('data.0.changed_by.id', $employee->id);
    }
}
