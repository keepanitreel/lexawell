<?php

namespace App\Providers;

use App\Services\Memory\AgentMemoryService;
use App\Services\Tools\DocumentSearchTool;
use App\Services\Tools\FileReaderTool;
use App\Services\Tools\SaveMemoryTool;
use App\Services\Tools\SqlQueryTool;
use App\Services\Tools\SummarizerTool;
use App\Services\Tools\ToolRegistry;
use Illuminate\Support\ServiceProvider;

class ToolServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(ToolRegistry::class, function () {
            $registry = new ToolRegistry;

            $registry->register(new DocumentSearchTool);
            $registry->register(new SqlQueryTool);
            $registry->register(new FileReaderTool);
            $registry->register(new SummarizerTool);
            $registry->register(new SaveMemoryTool(app(AgentMemoryService::class)));

            return $registry;
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
