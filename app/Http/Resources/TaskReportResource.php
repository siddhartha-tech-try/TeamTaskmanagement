<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'generated_at' => $this->resource['generated_at'],
            'filters' => $this->resource['filters'],
            'summary' => $this->resource['summary'],
            'by_status' => $this->resource['by_status'],
            'by_priority' => $this->resource['by_priority'],
            'workload' => $this->resource['workload'],
        ];
    }
}
