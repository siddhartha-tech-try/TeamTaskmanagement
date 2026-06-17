<?php

namespace App\Http\Controllers;

use App\Http\Requests\Api\UpdateTaskActionItemRequest;
use App\Models\Task;
use App\Models\TaskActionItem;
use App\Services\Tasks\TaskService;
use Illuminate\Http\RedirectResponse;

class TaskActionItemController extends Controller
{
    public function update(UpdateTaskActionItemRequest $request, Task $task, TaskActionItem $actionItem, TaskService $tasks): RedirectResponse
    {
        $tasks->updateActionItemCompletion(
            actor: $request->user(),
            task: $task,
            actionItem: $actionItem,
            isCompleted: (bool) $request->validated('is_completed'),
        );

        return back();
    }
}
