<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderTasksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:tasks,id'],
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
