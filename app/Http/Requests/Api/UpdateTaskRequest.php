<?php

namespace App\Http\Requests\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('task'));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $employeeOnly = ! $this->user()->isAdmin() && ! $this->user()->isManager();
        $taskId = $this->route('task')->id;

        return [
            'title' => ['sometimes', 'string', 'max:255', Rule::prohibitedIf($employeeOnly)],
            'description' => ['nullable', 'string', Rule::prohibitedIf($employeeOnly)],
            'priority' => ['sometimes', 'string', Rule::in(TaskPriority::values()), Rule::prohibitedIf($employeeOnly)],
            'status' => ['sometimes', 'string', Rule::in(TaskStatus::values())],
            'due_date' => ['sometimes', 'date', Rule::prohibitedIf($employeeOnly)],
            'assigned_to' => ['sometimes', 'integer', Rule::exists('users', 'id'), Rule::prohibitedIf($employeeOnly)],
            'assignee_ids' => ['sometimes', 'array', 'min:1', Rule::prohibitedIf($employeeOnly)],
            'assignee_ids.*' => ['required', 'integer', Rule::exists('users', 'id')],
            'action_items' => ['sometimes', 'array', 'max:50', Rule::prohibitedIf($employeeOnly)],
            'action_items.*.id' => [
                'sometimes',
                'integer',
                Rule::exists('task_action_items', 'id')->where('task_id', $taskId),
            ],
            'action_items.*.title' => ['required', 'string', 'max:255'],
        ];
    }
}
