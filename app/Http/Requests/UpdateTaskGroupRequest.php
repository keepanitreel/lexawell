<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskGroupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'orchestrator_prompt' => ['required', 'string', 'max:5000'],
            'icon' => ['nullable', 'string', 'max:50'],
            'is_shared' => ['boolean'],
            'agents' => ['sometimes', 'array', 'min:1'],
            'agents.*.agent_id' => ['required_with:agents', 'exists:agents,id'],
            'agents.*.role_description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
