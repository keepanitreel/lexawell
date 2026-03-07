<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDataSourceRequest extends FormRequest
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
            'configuration' => ['nullable', 'array'],
            'configuration.driver' => ['required_with:configuration', 'string', 'in:mysql,pgsql'],
            'configuration.host' => ['required_with:configuration', 'string', 'max:255'],
            'configuration.port' => ['required_with:configuration', 'integer', 'min:1', 'max:65535'],
            'configuration.database' => ['required_with:configuration', 'string', 'max:255'],
            'configuration.username' => ['required_with:configuration', 'string', 'max:255'],
            'configuration.password' => ['nullable', 'string', 'max:255'],
            'configuration.bucket' => ['nullable', 'string', 'max:255'],
            'configuration.region' => ['nullable', 'string', 'max:255'],
            'configuration.access_key' => ['nullable', 'string', 'max:255'],
            'configuration.secret_key' => ['nullable', 'string', 'max:255'],
            'configuration.prefix' => ['nullable', 'string', 'max:1000'],
            'configuration.endpoint' => ['nullable', 'string', 'url', 'max:1000'],
            'configuration.url' => ['nullable', 'string', 'url', 'max:1000'],
            'allowed_tables' => ['nullable', 'array'],
            'allowed_tables.*' => ['string', 'max:255'],
        ];
    }
}
