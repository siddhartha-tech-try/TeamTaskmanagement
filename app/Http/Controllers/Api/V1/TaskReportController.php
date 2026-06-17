<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TaskReportRequest;
use App\Http\Resources\TaskReportResource;
use App\Services\Reports\TaskReportService;

class TaskReportController extends Controller
{
    public function __construct(private readonly TaskReportService $reports) {}

    public function __invoke(TaskReportRequest $request): TaskReportResource
    {
        return new TaskReportResource(
            $this->reports->taskReport($request->validated()),
        );
    }
}
