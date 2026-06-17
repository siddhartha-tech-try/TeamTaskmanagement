<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskActionItem;
use App\Models\TaskStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TaskDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_tables_are_created_with_required_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('tasks', [
            'id',
            'title',
            'description',
            'priority',
            'status',
            'due_date',
            'assigned_to',
            'created_by',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('task_status_histories', [
            'id',
            'task_id',
            'changed_by',
            'old_status',
            'new_status',
            'changed_at',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('task_action_items', [
            'id',
            'task_id',
            'title',
            'is_completed',
            'completed_by',
            'completed_at',
            'position',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_task_model_casts_enums_and_dates(): void
    {
        $task = Task::factory()
            ->priority(TaskPriority::High)
            ->status(TaskStatus::InProgress)
            ->create();

        $this->assertSame(TaskPriority::High, $task->priority);
        $this->assertSame(TaskStatus::InProgress, $task->status);
        $this->assertNotNull($task->due_date);
    }

    public function test_task_relationships_are_available(): void
    {
        $creator = User::factory()->manager()->create();
        $assignee = User::factory()->employee()->create();

        $task = Task::factory()
            ->createdBy($creator)
            ->assignedTo($assignee)
            ->create();

        $history = TaskStatusHistory::factory()
            ->for($task)
            ->for($creator, 'changedBy')
            ->transition(TaskStatus::Pending, TaskStatus::InProgress)
            ->create();
        $actionItem = TaskActionItem::factory()
            ->for($task)
            ->completed($assignee)
            ->create();

        $this->assertTrue($task->createdBy->is($creator));
        $this->assertTrue($task->assignedTo->is($assignee));
        $this->assertTrue($creator->createdTasks->contains($task));
        $this->assertTrue($assignee->assignedTasks->contains($task));
        $this->assertTrue($task->statusHistories->contains($history));
        $this->assertTrue($history->changedBy->is($creator));
        $this->assertSame(TaskStatus::Pending, $history->old_status);
        $this->assertSame(TaskStatus::InProgress, $history->new_status);
        $this->assertTrue($task->actionItems->contains($actionItem));
        $this->assertTrue($actionItem->completedBy->is($assignee));
        $this->assertTrue($assignee->completedTaskActionItems->contains($actionItem));
    }
}
