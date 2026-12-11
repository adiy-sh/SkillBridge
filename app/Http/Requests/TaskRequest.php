<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // who may manage tasks is checked in TaskService
    }

    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'status'      => ['required', Rule::in(Task::STATUSES)],
            'priority'    => ['required', Rule::in(Task::PRIORITIES)],
            'due_date'    => ['required', 'date'],
        ];
    }
}