<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDataSourceRequest;
use App\Jobs\IndexDocumentJob;
use App\Models\DataSource;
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

    public function store(StoreDataSourceRequest $request): RedirectResponse
    {
        $dataSource = DataSource::create([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'type' => $request->validated('type'),
            'status' => 'pending',
        ]);

        if ($request->validated('type') === 'file_upload' && $request->hasFile('files')) {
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

        return redirect()->route('data-sources.show', $dataSource)
            ->with('success', 'Data source created successfully.');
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
        $storagePath = "data-sources/{$dataSource->team_id}/{$dataSource->id}";

        if (Storage::disk('local')->exists($storagePath)) {
            Storage::disk('local')->deleteDirectory($storagePath);
        }

        $dataSource->delete();

        return redirect()->route('data-sources.index')
            ->with('success', 'Data source deleted successfully.');
    }
}
