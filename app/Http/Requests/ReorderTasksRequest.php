<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReorderTasksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('tasks', 'id')->where('project_id', $this->route('project')->id),
            ],
        ];
    }

    /**
     * The task ids in their new order.
     *
     * @return list<int>
     */
    public function orderedIds(): array
    {
        return array_map(intval(...), array_values($this->validated('ids')));
    }
}
