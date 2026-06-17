<?php

namespace App\Http\Requests\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Task::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', 'string', Rule::in(TaskPriority::values())],
            'status' => ['sometimes', 'string', Rule::in(TaskStatus::values())],
            'due_date' => ['required', 'date'],
            'assigned_to' => ['required', 'integer', Rule::exists('users', 'id')],
            'assignee_ids' => ['sometimes', 'array', 'min:1'],
            'assignee_ids.*' => ['required', 'integer', Rule::exists('users', 'id')],
            'action_items' => ['sometimes', 'array', 'max:50'],
            'action_items.*.title' => ['required', 'string', 'max:255'],
        ];
    }
}
