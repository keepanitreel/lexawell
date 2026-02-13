<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class AgentToolPivot extends Pivot
{
    protected $table = 'agent_tool';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'configuration' => 'array',
        ];
    }
}
