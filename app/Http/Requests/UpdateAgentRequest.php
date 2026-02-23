<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAgentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:1000'],
            'icon' => ['required', 'string', 'max:50'],
            'data_sources' => ['nullable', 'array'],
            'data_sources.*.data_source_id' => ['required', 'integer', 'exists:data_sources,id'],
            'data_sources.*.priority' => ['integer', 'min:0', 'max:100'],
            'is_active' => ['boolean'],
            'system_prompt' => ['nullable', 'string', 'max:10000'],
            'prompt_persona' => ['nullable', 'string', 'max:2000'],
            'prompt_instructions' => ['nullable', 'string', 'max:5000'],
            'prompt_constraints' => ['nullable', 'string', 'max:2000'],
            'prompt_output_format' => ['nullable', 'string', 'max:2000'],
            'tools' => ['nullable', 'array'],
            'tools.*.tool_id' => ['required', 'integer', 'exists:tools,id'],
            'tools.*.configuration' => ['nullable', 'array'],
        ];
    }
}
