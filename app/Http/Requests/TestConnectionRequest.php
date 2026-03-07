<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TestConnectionRequest extends FormRequest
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
            'type' => ['required', 'string', 'in:database,s3,google_drive'],
            'configuration' => ['required', 'array'],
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
        ];
    }
}
