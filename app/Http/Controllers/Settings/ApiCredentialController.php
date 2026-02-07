<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreApiCredentialRequest;
use App\Http\Requests\Settings\UpdateApiCredentialRequest;
use App\Models\ApiCredential;
use App\Services\Security\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ApiCredentialController extends Controller
{
    /**
     * Display a listing of the API credentials.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', ApiCredential::class);

        $credentials = ApiCredential::query()
            ->orderBy('provider')
            ->orderBy('label')
            ->get()
            ->map(fn (ApiCredential $credential) => [
                'id' => $credential->id,
                'provider' => $credential->provider,
                'label' => $credential->label,
                'masked_key' => Str::mask($credential->api_key, '*', 0, -4),
                'is_default' => $credential->is_default,
                'created_at' => $credential->created_at->toDateTimeString(),
            ]);

        return Inertia::render('settings/ApiCredentials', [
            'credentials' => $credentials,
        ]);
    }

    /**
     * Store a newly created API credential.
     */
    public function store(StoreApiCredentialRequest $request): RedirectResponse
    {
        Gate::authorize('create', ApiCredential::class);

        $validated = $request->validated();

        if (! empty($validated['is_default'])) {
            ApiCredential::query()
                ->provider($validated['provider'])
                ->default()
                ->update(['is_default' => false]);
        }

        $credential = ApiCredential::query()->create($validated);

        app(AuditService::class)->logCreated($credential, 'credential.created');

        return back();
    }

    /**
     * Update the specified API credential.
     */
    public function update(UpdateApiCredentialRequest $request, ApiCredential $apiCredential): RedirectResponse
    {
        Gate::authorize('update', $apiCredential);

        $validated = $request->validated();

        if (! empty($validated['is_default'])) {
            ApiCredential::query()
                ->provider($apiCredential->provider)
                ->where('id', '!=', $apiCredential->id)
                ->default()
                ->update(['is_default' => false]);
        }

        $apiCredential->update($validated);

        return back();
    }

    /**
     * Remove the specified API credential.
     */
    public function destroy(ApiCredential $apiCredential): RedirectResponse
    {
        Gate::authorize('delete', $apiCredential);

        app(AuditService::class)->logDeleted($apiCredential, 'credential.deleted');

        $apiCredential->delete();

        return back();
    }
}
