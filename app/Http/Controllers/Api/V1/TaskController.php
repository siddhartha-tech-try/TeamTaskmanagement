<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexTaskRequest;
use App\Http\Requests\Api\StoreTaskRequest;
use App\Http\Requests\Api\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Http\Resources\TaskStatusHistoryResource;
use App\Models\Task;
use App\Services\Tasks\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    public function index(IndexTaskRequest $request): AnonymousResourceCollection
    {
        return TaskResource::collection(
            $this->tasks->paginate($request->user(), $request->validated()),
        );
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $this->tasks->create($request->user(), $request->validated());

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, Task $task): TaskResource
    {
        $this->authorize('view', $task);

        return new TaskResource($task->load(['assignedTo.roles', 'assignees.roles', 'createdBy.roles', 'actionItems.completedBy']));
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        return new TaskResource(
            $this->tasks->update($request->user(), $task, $request->validated()),
        );
    }

    public function destroy(Request $request, Task $task): Response
    {
        $this->authorize('delete', $task);

        $this->tasks->delete($task);

        return response()->noContent();
    }

    public function history(Request $request, Task $task): AnonymousResourceCollection
    {
        $this->authorize('view', $task);

        return TaskStatusHistoryResource::collection($this->tasks->history($task));
    }
}
