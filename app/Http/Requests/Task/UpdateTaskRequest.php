<?php

declare(strict_types=1);

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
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
            'title'           => ['sometimes', 'string', 'max:255'],
            'description'     => ['nullable', 'string', 'max:10000'],
            'status'          => ['sometimes', Rule::enum(TaskStatus::class)],
            'priority'        => ['sometimes', Rule::enum(TaskPriority::class)],
            'assigned_to'     => ['nullable', 'integer', 'exists:users,id'],
            'due_date'        => ['nullable', 'date'],
            'estimated_hours' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'logged_hours'    => ['sometimes', 'integer', 'min:0'],
        ];
    }
}

