<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $teamId = $this->user()->currentTeam()?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('agents')->where('team_id', $teamId)->ignore($this->route('agent')),
            ],
            'description' => ['required', 'string', 'max:1000'],
            'icon' => ['required', 'string', 'max:50'],
            'supported_data_source_types' => ['required', 'array', 'min:1'],
            'supported_data_source_types.*' => ['string', 'in:file_upload,database,s3,google_drive'],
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
