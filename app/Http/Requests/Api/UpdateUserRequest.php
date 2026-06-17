<?php

namespace App\Http\Requests\Api;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('user'));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $targetUserId = $this->route('user')->id;
        $admin = $this->user()->isAdmin();

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($targetUserId),
                Rule::prohibitedIf(! $admin),
            ],
            'password' => ['sometimes', 'nullable', 'string', 'min:8', Rule::prohibitedIf(! $admin)],
            'roles' => ['sometimes', 'array', 'min:1', Rule::prohibitedIf(! $admin)],
            'roles.*' => ['required', 'string', Rule::in(UserRole::values())],
        ];
    }
}
