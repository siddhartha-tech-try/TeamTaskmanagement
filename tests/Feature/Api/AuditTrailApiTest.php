<?php

namespace Tests\Feature\Api;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuditTrailApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_global_audit_trails(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create([
            'name' => 'Audit Actor',
        ]);
        $task = Task::factory()->create([
            'title' => 'API audited task',
        ]);

        TaskStatusHistory::factory()
            ->for($task)
            ->for($manager, 'changedBy')
            ->transition(TaskStatus::Pending, TaskStatus::Completed)
            ->create();

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/audit-trails')
            ->assertOk()
            ->assertJsonPath('data.0.task.title', 'API audited task')
            ->assertJsonPath('data.0.task.deleted', false)
            ->assertJsonPath('data.0.old_status', TaskStatus::Pending->value)
            ->assertJsonPath('data.0.new_status', TaskStatus::Completed->value)
            ->assertJsonPath('data.0.changed_by.name', 'Audit Actor');
    }

    public function test_admin_can_filter_global_audit_trails(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $visibleTask = Task::factory()->create([
            'title' => 'Filtered audit task',
        ]);
        $hiddenTask = Task::factory()->create([
            'title' => 'Other audit task',
        ]);

        TaskStatusHistory::factory()
            ->for($visibleTask)
            ->for($manager, 'changedBy')
            ->transition(TaskStatus::Pending, TaskStatus::Completed)
            ->create();
        TaskStatusHistory::factory()
            ->for($hiddenTask)
            ->for($manager, 'changedBy')
            ->transition(TaskStatus::Pending, TaskStatus::InProgress)
            ->create();

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/audit-trails?search=Filtered&status='.TaskStatus::Completed->value)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.task.title', 'Filtered audit task')
            ->assertJsonPath('data.0.new_status', TaskStatus::Completed->value);
    }

    public function test_non_admin_users_cannot_list_global_audit_trails(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();

        Sanctum::actingAs($manager);

        $this->getJson('/api/v1/audit-trails')
            ->assertForbidden();

        Sanctum::actingAs($employee);

        $this->getJson('/api/v1/audit-trails')
            ->assertForbidden();
    }
}
