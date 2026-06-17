<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskActionItem;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskChecklistCompletedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TaskManagementPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_user_can_open_task_management_page(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()
            ->assignedTo($employee)
            ->createdBy($manager)
            ->create([
                'title' => 'Prepare sprint report',
            ]);

        $this->actingAs($manager)
            ->get('/tasks')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tasks/index')
                ->where('tasks.data.0.id', $task->id)
                ->where('tasks.data.0.title', 'Prepare sprint report')
                ->where('tasks.data.0.assigned_to.id', $employee->id)
                ->where('canCreateTasks', true)
            );
    }

    public function test_manager_can_open_create_task_page(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create([
            'name' => 'Assignable Employee',
        ]);

        $this->actingAs($manager)
            ->get('/tasks/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tasks/create')
                ->where('assignees.0.id', $employee->id)
                ->where('assignees.0.name', 'Assignable Employee')
                ->where('priorityOptions.0', TaskPriority::Low->value)
                ->where('statusOptions.0', TaskStatus::Pending->value)
            );
    }

    public function test_manager_can_create_task_from_web_form(): void
    {
        Notification::fake();

        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $additionalEmployee = User::factory()->employee()->create();

        $this->actingAs($manager)
            ->post('/tasks', [
                'title' => 'Create from dashboard',
                'description' => 'Visible through the task management screen.',
                'priority' => TaskPriority::High->value,
                'status' => TaskStatus::Pending->value,
                'due_date' => now()->addDays(3)->toDateString(),
                'assigned_to' => $employee->id,
                'assignee_ids' => [$employee->id, $additionalEmployee->id],
                'action_items' => [
                    ['title' => 'Draft checklist item'],
                    ['title' => 'Review checklist item'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'title' => 'Create from dashboard',
            'assigned_to' => $employee->id,
            'created_by' => $manager->id,
        ]);

        $this->assertDatabaseHas('task_assignees', [
            'user_id' => $employee->id,
            'assigned_by' => $manager->id,
        ]);
        $this->assertDatabaseHas('task_assignees', [
            'user_id' => $additionalEmployee->id,
            'assigned_by' => $manager->id,
        ]);
        $this->assertDatabaseHas('task_action_items', [
            'title' => 'Draft checklist item',
            'position' => 0,
        ]);
        $this->assertDatabaseHas('task_action_items', [
            'title' => 'Review checklist item',
            'position' => 1,
        ]);

        Notification::assertSentTo($employee, TaskAssignedNotification::class);
        Notification::assertSentTo($additionalEmployee, TaskAssignedNotification::class);
    }

    public function test_manager_can_open_edit_task_page(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()
            ->assignedTo($employee)
            ->createdBy($manager)
            ->create([
                'title' => 'Needs editing',
            ]);
        TaskActionItem::factory()
            ->for($task)
            ->create([
                'title' => 'Existing item',
            ]);

        $this->actingAs($manager)
            ->get("/tasks/{$task->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tasks/edit')
                ->where('task.id', $task->id)
                ->where('task.title', 'Needs editing')
                ->where('task.assigned_to.id', $employee->id)
                ->where('task.action_items.0.title', 'Existing item')
            );
    }

    public function test_assigned_employee_can_open_task_details_page(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()
            ->assignedTo($employee)
            ->createdBy($manager)
            ->create([
                'title' => 'Detailed employee task',
            ]);
        TaskActionItem::factory()
            ->for($task)
            ->create([
                'title' => 'Employee checklist item',
            ]);

        $this->actingAs($employee)
            ->get("/tasks/{$task->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tasks/show')
                ->where('task.id', $task->id)
                ->where('task.title', 'Detailed employee task')
                ->where('task.action_items.0.title', 'Employee checklist item')
                ->where('canManageTasks', false)
                ->where('canUpdateChecklist', true)
            );
    }

    public function test_manager_can_open_task_details_page_without_checklist_update_permission(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()
            ->assignedTo($employee)
            ->createdBy($manager)
            ->create();

        $this->actingAs($manager)
            ->get("/tasks/{$task->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tasks/show')
                ->where('task.id', $task->id)
                ->where('canManageTasks', true)
                ->where('canUpdateChecklist', false)
            );
    }

    public function test_manager_can_update_due_date_priority_and_assignees(): void
    {
        Notification::fake();

        $manager = User::factory()->manager()->create();
        $originalAssignee = User::factory()->employee()->create();
        $newPrimaryAssignee = User::factory()->employee()->create();
        $additionalAssignee = User::factory()->employee()->create();
        $task = Task::factory()
            ->assignedTo($originalAssignee)
            ->createdBy($manager)
            ->priority(TaskPriority::Low)
            ->create([
                'due_date' => now()->addDay()->toDateString(),
            ]);

        $this->actingAs($manager)
            ->patch("/tasks/{$task->id}", [
                'title' => 'Updated editable task',
                'description' => 'Updated through the dashboard.',
                'priority' => TaskPriority::High->value,
                'status' => TaskStatus::InProgress->value,
                'due_date' => now()->addDays(10)->toDateString(),
                'assigned_to' => $newPrimaryAssignee->id,
                'assignee_ids' => [$newPrimaryAssignee->id, $additionalAssignee->id],
                'action_items' => [
                    ['title' => 'Updated checklist item'],
                ],
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated editable task',
            'priority' => TaskPriority::High->value,
            'status' => TaskStatus::InProgress->value,
            'assigned_to' => $newPrimaryAssignee->id,
        ]);
        $this->assertDatabaseHas('task_assignees', [
            'task_id' => $task->id,
            'user_id' => $newPrimaryAssignee->id,
        ]);
        $this->assertDatabaseHas('task_assignees', [
            'task_id' => $task->id,
            'user_id' => $additionalAssignee->id,
        ]);
        $this->assertDatabaseMissing('task_assignees', [
            'task_id' => $task->id,
            'user_id' => $originalAssignee->id,
        ]);
        $this->assertDatabaseHas('task_action_items', [
            'task_id' => $task->id,
            'title' => 'Updated checklist item',
        ]);
    }

    public function test_employee_can_complete_action_item_from_web(): void
    {
        Notification::fake();

        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()
            ->assignedTo($employee)
            ->createdBy($manager)
            ->create();
        $actionItem = TaskActionItem::factory()
            ->for($task)
            ->create();

        $this->actingAs($employee)
            ->patch("/tasks/{$task->id}/action-items/{$actionItem->id}", [
                'is_completed' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('task_action_items', [
            'id' => $actionItem->id,
            'is_completed' => true,
            'completed_by' => $employee->id,
        ]);

        Notification::assertSentTo($manager, TaskChecklistCompletedNotification::class);
    }

    public function test_manager_can_soft_delete_task_from_web(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()
            ->assignedTo($employee)
            ->createdBy($manager)
            ->create();

        $this->actingAs($manager)
            ->delete("/tasks/{$task->id}")
            ->assertRedirect(route('tasks.index'));

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_employee_only_sees_assigned_tasks_on_task_management_page(): void
    {
        $employee = User::factory()->employee()->create();
        $otherEmployee = User::factory()->employee()->create();

        Task::factory()
            ->assignedTo($employee)
            ->create([
                'title' => 'Visible task',
            ]);

        Task::factory()
            ->assignedTo($otherEmployee)
            ->create([
                'title' => 'Hidden task',
            ]);

        $this->actingAs($employee)
            ->get('/tasks')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tasks/index')
                ->has('tasks.data', 1)
                ->where('tasks.data.0.title', 'Visible task')
                ->where('canCreateTasks', false)
            );
    }

    public function test_employee_can_see_task_when_added_as_additional_assignee(): void
    {
        $manager = User::factory()->manager()->create();
        $primaryAssignee = User::factory()->employee()->create();
        $additionalAssignee = User::factory()->employee()->create();
        $task = Task::factory()
            ->assignedTo($primaryAssignee)
            ->createdBy($manager)
            ->create([
                'title' => 'Shared task',
            ]);

        $task->assignees()->sync([
            $primaryAssignee->id => ['assigned_by' => $manager->id],
            $additionalAssignee->id => ['assigned_by' => $manager->id],
        ]);

        $this->actingAs($additionalAssignee)
            ->get('/tasks')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tasks/index')
                ->has('tasks.data', 1)
                ->where('tasks.data.0.title', 'Shared task')
            );
    }

    public function test_employee_cannot_open_create_task_page(): void
    {
        $employee = User::factory()->employee()->create();

        $this->actingAs($employee)
            ->get('/tasks/create')
            ->assertForbidden();
    }

    public function test_unapproved_user_cannot_open_task_management_page(): void
    {
        $user = User::factory()->unapproved()->employee()->create();

        $this->actingAs($user)
            ->get('/tasks')
            ->assertRedirect(route('approval.pending'));
    }
}
