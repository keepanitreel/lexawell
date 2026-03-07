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
            'ai_context' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', 'string', 'in:file_upload,google_drive,database,s3'],
            'files' => ['required_if:type,file_upload', 'array'],
            'files.*' => ['file', 'max:51200', 'mimes:pdf,csv,txt,md,doc,docx,json,xlsx'],
            'configuration' => ['required_unless:type,file_upload', 'nullable', 'array'],
            'configuration.driver' => ['required_if:type,database', 'string', 'in:mysql,pgsql'],
            'configuration.host' => ['required_if:type,database', 'string', 'max:255'],
            'configuration.port' => ['required_if:type,database', 'integer', 'min:1', 'max:65535'],
            'configuration.database' => ['required_if:type,database', 'string', 'max:255'],
            'configuration.username' => ['required_if:type,database', 'string', 'max:255'],
            'configuration.password' => ['nullable', 'string', 'max:255'],
            'configuration.bucket' => ['required_if:type,s3', 'string', 'max:255'],
            'configuration.region' => ['required_if:type,s3', 'string', 'max:255'],
            'configuration.access_key' => ['required_if:type,s3', 'string', 'max:255'],
            'configuration.secret_key' => ['required_if:type,s3', 'string', 'max:255'],
            'configuration.prefix' => ['nullable', 'string', 'max:1000'],
            'configuration.endpoint' => ['nullable', 'string', 'url', 'max:1000'],
            'configuration.url' => ['nullable', 'string', 'url', 'max:1000'],
            'configuration.access_token' => ['required_if:type,google_drive', 'string'],
            'configuration.refresh_token' => ['nullable', 'string'],
            'configuration.token_expires_at' => ['required_if:type,google_drive', 'date'],
        ];
    }
}
