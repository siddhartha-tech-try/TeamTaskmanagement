<?php

namespace Tests\Feature\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_view_task_report(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create([
            'name' => 'Alpha Employee',
        ]);
        $otherEmployee = User::factory()->employee()->create([
            'name' => 'Beta Employee',
        ]);

        Task::factory()
            ->assignedTo($employee)
            ->priority(TaskPriority::High)
            ->status(TaskStatus::Pending)
            ->create(['due_date' => now()->subDay()->toDateString()]);

        Task::factory()
            ->assignedTo($employee)
            ->priority(TaskPriority::Medium)
            ->status(TaskStatus::InProgress)
            ->create(['due_date' => now()->addDay()->toDateString()]);

        Task::factory()
            ->assignedTo($employee)
            ->priority(TaskPriority::Low)
            ->status(TaskStatus::Completed)
            ->create(['due_date' => now()->subDays(2)->toDateString()]);

        Task::factory()
            ->assignedTo($otherEmployee)
            ->priority(TaskPriority::Low)
            ->status(TaskStatus::Pending)
            ->create(['due_date' => now()->addDays(5)->toDateString()]);

        Sanctum::actingAs($manager);

        $response = $this->getJson('/api/v1/reports/tasks');

        $response
            ->assertOk()
            ->assertJsonPath('data.summary.total', 4)
            ->assertJsonPath('data.summary.pending', 2)
            ->assertJsonPath('data.summary.in_progress', 1)
            ->assertJsonPath('data.summary.completed', 1)
            ->assertJsonPath('data.summary.overdue', 1)
            ->assertJsonPath('data.by_status.pending', 2)
            ->assertJsonPath('data.by_status.in-progress', 1)
            ->assertJsonPath('data.by_status.completed', 1)
            ->assertJsonPath('data.by_priority.low', 2)
            ->assertJsonPath('data.by_priority.medium', 1)
            ->assertJsonPath('data.by_priority.high', 1);

        $workload = collect($response->json('data.workload'))->keyBy('user.id');

        $this->assertSame(3, $workload[$employee->id]['assigned_total']);
        $this->assertSame(1, $workload[$employee->id]['pending_total']);
        $this->assertSame(1, $workload[$employee->id]['in_progress_total']);
        $this->assertSame(1, $workload[$employee->id]['completed_total']);
        $this->assertSame(1, $workload[$employee->id]['overdue_total']);

        $this->assertSame(1, $workload[$otherEmployee->id]['assigned_total']);
    }

    public function test_admin_can_filter_task_report_by_assignee(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $otherEmployee = User::factory()->employee()->create();

        Task::factory()
            ->assignedTo($employee)
            ->priority(TaskPriority::High)
            ->status(TaskStatus::Pending)
            ->create(['due_date' => now()->addDay()->toDateString()]);

        Task::factory()
            ->assignedTo($otherEmployee)
            ->priority(TaskPriority::Low)
            ->status(TaskStatus::Completed)
            ->create(['due_date' => now()->addDay()->toDateString()]);

        Sanctum::actingAs($admin);

        $response = $this->getJson("/api/v1/reports/tasks?assigned_to={$employee->id}");

        $response
            ->assertOk()
            ->assertJsonPath('data.filters.assigned_to', (string) $employee->id)
            ->assertJsonPath('data.summary.total', 1)
            ->assertJsonPath('data.summary.pending', 1)
            ->assertJsonPath('data.summary.completed', 0)
            ->assertJsonCount(1, 'data.workload')
            ->assertJsonPath('data.workload.0.user.id', $employee->id);
    }

    public function test_report_counts_additional_assignees_in_workload_and_filters(): void
    {
        $admin = User::factory()->admin()->create();
        $primaryAssignee = User::factory()->employee()->create();
        $additionalAssignee = User::factory()->employee()->create();
        $task = Task::factory()
            ->assignedTo($primaryAssignee)
            ->priority(TaskPriority::High)
            ->status(TaskStatus::Pending)
            ->create(['due_date' => now()->addDay()->toDateString()]);

        $task->assignees()->sync([
            $primaryAssignee->id => ['assigned_by' => $admin->id],
            $additionalAssignee->id => ['assigned_by' => $admin->id],
        ]);

        Sanctum::actingAs($admin);

        $response = $this->getJson("/api/v1/reports/tasks?assigned_to={$additionalAssignee->id}");

        $response
            ->assertOk()
            ->assertJsonPath('data.summary.total', 1)
            ->assertJsonPath('data.workload.0.user.id', $additionalAssignee->id)
            ->assertJsonPath('data.workload.0.assigned_total', 1);
    }

    public function test_employee_cannot_view_task_report(): void
    {
        $employee = User::factory()->employee()->create();

        Sanctum::actingAs($employee);

        $this->getJson('/api/v1/reports/tasks')
            ->assertForbidden();
    }

    public function test_task_report_requires_authentication(): void
    {
        $this->getJson('/api/v1/reports/tasks')
            ->assertUnauthorized();
    }
}
