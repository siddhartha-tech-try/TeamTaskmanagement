<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskStatusHistoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'task_id' => $this->task_id,
            'old_status' => $this->old_status?->value,
            'new_status' => $this->new_status->value,
            'changed_at' => $this->changed_at?->toISOString(),
            'task' => $this->whenLoaded('task', fn (): array => [
                'id' => $this->task?->id,
                'title' => $this->task?->title,
                'deleted' => $this->task?->trashed() ?? false,
            ]),
            'changed_by' => new UserResource($this->whenLoaded('changedBy')),
        ];
    }
}
