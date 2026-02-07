<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDataSourceRequest extends FormRequest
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
            'type' => ['required', 'string', 'in:file_upload,google_drive,database,s3'],
            'files' => ['required_if:type,file_upload', 'array'],
            'files.*' => ['file', 'max:51200', 'mimes:pdf,csv,txt,md,doc,docx,json,xlsx'],
        ];
    }
}
