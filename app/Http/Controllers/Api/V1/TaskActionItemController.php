<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateTaskActionItemRequest;
use App\Http\Resources\TaskActionItemResource;
use App\Models\Task;
use App\Models\TaskActionItem;
use App\Services\Tasks\TaskService;

class TaskActionItemController extends Controller
{
    public function update(UpdateTaskActionItemRequest $request, Task $task, TaskActionItem $actionItem, TaskService $tasks): TaskActionItemResource
    {
        return new TaskActionItemResource(
            $tasks->updateActionItemCompletion(
                actor: $request->user(),
                task: $task,
                actionItem: $actionItem,
                isCompleted: (bool) $request->validated('is_completed'),
            ),
        );
    }
}
