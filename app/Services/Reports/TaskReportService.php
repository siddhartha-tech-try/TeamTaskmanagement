<?php

namespace App\Services\Reports;

use App\Repositories\TaskReportRepository;

class TaskReportService
{
    public function __construct(private readonly TaskReportRepository $reports) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function taskReport(array $filters): array
    {
        return $this->reports->taskReport($filters);
    }
}
