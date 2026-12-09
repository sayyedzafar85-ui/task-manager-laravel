<?php

namespace App\Http\Requests\Task;

use App\Enums\Role;
use App\Enums\TaskPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'assigned_to' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', Role::User->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'assigned_to.exists' => 'Tasks can only be assigned to a registered user.',
        ];
    }
}
