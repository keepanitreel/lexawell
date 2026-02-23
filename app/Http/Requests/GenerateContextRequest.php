<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateContextRequest extends FormRequest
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
            'type' => ['required', 'string', 'in:database,s3,file_upload'],
            'configuration' => ['required_without:data_source_id', 'nullable', 'array'],
            'data_source_id' => ['required_without:configuration', 'nullable', 'integer', 'exists:data_sources,id'],
            'messages' => ['required', 'array', 'min:1'],
            'messages.*.role' => ['required', 'string', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string'],
            'current_context' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
