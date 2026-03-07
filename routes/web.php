<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DataSourceContextController;
use App\Http\Controllers\DataSourceController;
use App\Http\Controllers\DataSourceTableController;
use App\Http\Controllers\TaskGroupController;
use App\Http\Controllers\TestConnectionController;
use App\Models\Agent;
use App\Models\Conversation;
use App\Models\DataSource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('Dashboard', [
            'stats' => [
                'agents' => Agent::count(),
                'dataSources' => DataSource::count(),
                'conversations' => Conversation::where('user_id', Auth::id())->count(),
            ],
            'recentConversations' => Conversation::query()
                ->where('user_id', Auth::id())
                ->with('agent:id,name,icon')
                ->latest()
                ->limit(5)
                ->get(['id', 'title', 'status', 'agent_id', 'updated_at']),
        ]);
    })->name('dashboard');

    Route::post('data-sources/test-connection', TestConnectionController::class)
        ->middleware('throttle:test-connection')
        ->name('data-sources.test-connection');

    Route::post('data-sources/generate-context', DataSourceContextController::class)
        ->name('data-sources.generate-context');

    Route::resource('agents', AgentController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

    Route::post('data-sources/{data_source}/tables/refresh', DataSourceTableController::class)
        ->name('data-sources.tables.refresh');

    Route::resource('data-sources', DataSourceController::class)
        ->only(['index', 'show', 'create', 'store', 'edit', 'update', 'destroy']);
    Route::post('data-sources/{data_source}/reindex', [DataSourceController::class, 'reindex'])
        ->name('data-sources.reindex');

    Route::resource('conversations', ConversationController::class)
        ->only(['index', 'store', 'show', 'destroy']);
    Route::post('conversations/{conversation}/messages', [ConversationController::class, 'sendMessage'])
        ->middleware('throttle:chat-message')
        ->name('conversations.message');

    Route::resource('task-groups', TaskGroupController::class);
    Route::post('task-groups/{task_group}/start', [TaskGroupController::class, 'start'])
        ->name('task-groups.start');
});

require __DIR__.'/settings.php';
