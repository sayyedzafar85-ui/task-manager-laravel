<?php

namespace App\Http\Requests\Task;

use App\Enums\Role;
use App\Enums\TaskPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['sometimes', 'required', 'integer', 'exists:projects,id'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'priority' => ['sometimes', 'required', Rule::enum(TaskPriority::class)],
            'due_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'assigned_to' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', Role::User->value),
            ],
        ];
    }
}
