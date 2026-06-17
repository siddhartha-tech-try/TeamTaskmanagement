<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuditTrailPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_global_audit_trail_page(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create([
            'name' => 'Audit Manager',
        ]);
        $task = Task::factory()->create([
            'title' => 'Quarterly planning',
        ]);

        TaskStatusHistory::factory()
            ->for($task)
            ->for($manager, 'changedBy')
            ->transition(TaskStatus::Pending, TaskStatus::InProgress)
            ->create([
                'changed_at' => now()->subHour(),
            ]);

        $this->actingAs($admin)
            ->get('/audit-trails')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('audit-trails/index')
                ->where('auditTrails.data.0.task.title', 'Quarterly planning')
                ->where('auditTrails.data.0.old_status', TaskStatus::Pending->value)
                ->where('auditTrails.data.0.new_status', TaskStatus::InProgress->value)
                ->where('auditTrails.data.0.changed_by.name', 'Audit Manager')
                ->where('actorOptions.0.id', $manager->id)
            );
    }

    public function test_admin_can_filter_audit_trails_by_task_title_and_status(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $visibleTask = Task::factory()->create([
            'title' => 'Visible audit task',
        ]);
        $hiddenTask = Task::factory()->create([
            'title' => 'Hidden audit task',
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

        $this->actingAs($admin)
            ->get('/audit-trails?search=Visible&status='.TaskStatus::Completed->value)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('audit-trails/index')
                ->has('auditTrails.data', 1)
                ->where('auditTrails.data.0.task.title', 'Visible audit task')
                ->where('auditTrails.data.0.new_status', TaskStatus::Completed->value)
            );
    }

    public function test_non_admin_users_cannot_open_audit_trail_page(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();

        $this->actingAs($manager)
            ->get('/audit-trails')
            ->assertForbidden();

        $this->actingAs($employee)
            ->get('/audit-trails')
            ->assertForbidden();
    }

    public function test_audit_trail_page_shows_soft_deleted_task_context(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $task = Task::factory()->create([
            'title' => 'Deleted but visible in audit',
        ]);

        TaskStatusHistory::factory()
            ->for($task)
            ->for($manager, 'changedBy')
            ->transition(TaskStatus::Pending, TaskStatus::InProgress)
            ->create();

        $task->delete();

        $this->actingAs($admin)
            ->get('/audit-trails')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auditTrails.data.0.task.title', 'Deleted but visible in audit')
                ->where('auditTrails.data.0.task.deleted', true)
            );
    }
}
