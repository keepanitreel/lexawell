<?php

arch('all tenant models use BelongsToTeam trait')
    ->expect('App\Models\DataSource')
    ->toUse('App\Concerns\BelongsToTeam');

arch('api credentials model uses BelongsToTeam trait')
    ->expect('App\Models\ApiCredential')
    ->toUse('App\Concerns\BelongsToTeam');

arch('conversation model uses BelongsToTeam trait')
    ->expect('App\Models\Conversation')
    ->toUse('App\Concerns\BelongsToTeam');

arch('task group model uses BelongsToTeam trait')
    ->expect('App\Models\TaskGroup')
    ->toUse('App\Concerns\BelongsToTeam');

arch('audit log model uses BelongsToTeam trait')
    ->expect('App\Models\AuditLog')
    ->toUse('App\Concerns\BelongsToTeam');

arch('document search tool implements ToolInterface')
    ->expect('App\Services\Tools\DocumentSearchTool')
    ->toImplement('App\Contracts\ToolInterface');

arch('sql query tool implements ToolInterface')
    ->expect('App\Services\Tools\SqlQueryTool')
    ->toImplement('App\Contracts\ToolInterface');

arch('file reader tool implements ToolInterface')
    ->expect('App\Services\Tools\FileReaderTool')
    ->toImplement('App\Contracts\ToolInterface');

arch('summarizer tool implements ToolInterface')
    ->expect('App\Services\Tools\SummarizerTool')
    ->toImplement('App\Contracts\ToolInterface');

arch('controllers do not use DB facade directly')
    ->expect('App\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('env function is not used outside config files')
    ->expect('env')
    ->not->toBeUsedIn('App');
