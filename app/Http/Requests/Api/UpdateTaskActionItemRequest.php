<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskActionItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');
        $actionItem = $this->route('actionItem');

        return $actionItem->task_id === $task->id
            && $this->user()->can('updateActionItem', $task);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'is_completed' => ['required', 'boolean'],
        ];
    }
}
