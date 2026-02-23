<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDataSourceRequest;
use App\Http\Requests\UpdateDataSourceRequest;
use App\Jobs\IndexDocumentJob;
use App\Models\DataSource;
use App\Models\TeamUsage;
use App\Services\Billing\PlanLimitService;
use App\Services\Connectors\ConnectorFactory;
use App\Services\Security\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DataSourceController extends Controller
{
    public function index(): Response
    {
        $dataSources = DataSource::query()
            ->withCount('documents')
            ->latest()
            ->get();

        return Inertia::render('DataSources/Index', [
            'dataSources' => $dataSources,
        ]);
    }

    public function show(DataSource $dataSource): Response
    {
        $dataSource->load('documents');

        return Inertia::render('DataSources/Show', [
            'dataSource' => $dataSource,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('DataSources/Create');
    }

    public function store(StoreDataSourceRequest $request, PlanLimitService $planLimitService): RedirectResponse
    {
        $team = $request->user()->currentTeam();
        $planLimitService->enforce($team, 'add_data_source');

        $type = $request->validated('type');

        $dataSource = DataSource::create([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'type' => $type,
            'status' => 'pending',
            'configuration' => $request->validated('configuration'),
            'ai_context' => $request->validated('ai_context'),
        ]);

        TeamUsage::currentForTeam($team)->incrementMetric('data_sources_count');

        app(AuditService::class)->logCreated($dataSource, 'data_source.created');

        match ($type) {
            'file_upload' => $this->handleFileUpload($dataSource, $request),
            'database' => $this->handleDatabaseSource($dataSource),
            's3' => $this->handleS3Source($dataSource),
            'google_drive' => $this->handleGoogleDriveSource($dataSource),
            default => null,
        };

        return redirect()->route('data-sources.show', $dataSource)
            ->with('success', 'Data source created successfully.');
    }

    public function edit(DataSource $dataSource): Response
    {
        return Inertia::render('DataSources/Edit', [
            'dataSource' => $dataSource,
        ]);
    }

    public function update(UpdateDataSourceRequest $request, DataSource $dataSource): RedirectResponse
    {
        $updates = [
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'ai_context' => $request->validated('ai_context'),
        ];

        $configuration = $request->validated('configuration');

        if ($configuration) {
            // Merge with existing config, preserving password if not provided
            $existing = $dataSource->configuration ?? [];
            if (empty($configuration['password']) && ! empty($existing['password'])) {
                $configuration['password'] = $existing['password'];
            }
            if (empty($configuration['secret_key']) && ! empty($existing['secret_key'])) {
                $configuration['secret_key'] = $existing['secret_key'];
            }

            $updates['configuration'] = $configuration;
        }

        $dataSource->update($updates);

        if ($configuration) {
            match ($dataSource->type) {
                'database' => $this->handleDatabaseSource($dataSource),
                's3' => $this->handleS3Source($dataSource),
                default => null,
            };
        }

        return redirect()->route('data-sources.show', $dataSource)
            ->with('success', 'Data source updated successfully.');
    }

    public function reindex(DataSource $dataSource): RedirectResponse
    {
        $dataSource->documents->each(function ($document) {
            $document->chunks()->delete();
            $document->update(['chunk_count' => 0]);

            IndexDocumentJob::dispatch($document);
        });

        $dataSource->update(['status' => 'pending', 'error_message' => null]);

        return redirect()->route('data-sources.show', $dataSource)
            ->with('success', 'Re-indexing started.');
    }

    public function destroy(DataSource $dataSource): RedirectResponse
    {
        app(AuditService::class)->logDeleted($dataSource, 'data_source.deleted');

        $storagePath = "data-sources/{$dataSource->team_id}/{$dataSource->id}";

        if (Storage::disk('local')->exists($storagePath)) {
            Storage::disk('local')->deleteDirectory($storagePath);
        }

        $dataSource->delete();

        return redirect()->route('data-sources.index')
            ->with('success', 'Data source deleted successfully.');
    }

    private function handleFileUpload(DataSource $dataSource, StoreDataSourceRequest $request): void
    {
        if (! $request->hasFile('files')) {
            return;
        }

        $storagePath = "data-sources/{$dataSource->team_id}/{$dataSource->id}";

        foreach ($request->file('files') as $file) {
            $path = $file->store($storagePath, 'local');

            $document = $dataSource->documents()->create([
                'title' => $file->getClientOriginalName(),
                'file_path' => Storage::disk('local')->path($path),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'content_hash' => hash_file('sha256', $file->getRealPath()),
            ]);

            IndexDocumentJob::dispatch($document);
        }
    }

    private function handleDatabaseSource(DataSource $dataSource): void
    {
        $connector = app(ConnectorFactory::class)->make($dataSource);

        if ($connector->testConnection($dataSource)) {
            $dataSource->update(['status' => 'ready']);
            $dataSource->refreshSchemaCache();
        } else {
            $dataSource->update([
                'status' => 'failed',
                'error_message' => 'Could not connect to the database. Please verify your credentials.',
            ]);
        }
    }

    private function handleS3Source(DataSource $dataSource): void
    {
        $connector = app(ConnectorFactory::class)->make($dataSource);

        if ($connector->testConnection($dataSource)) {
            $dataSource->update(['status' => 'ready']);
        } else {
            $dataSource->update([
                'status' => 'failed',
                'error_message' => 'Could not connect to S3. Please verify your credentials and bucket configuration.',
            ]);
        }
    }

    private function handleGoogleDriveSource(DataSource $dataSource): void
    {
        $dataSource->update(['status' => 'pending']);
    }
}
