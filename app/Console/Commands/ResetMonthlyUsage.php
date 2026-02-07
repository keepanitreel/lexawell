<?php

namespace App\Console\Commands;

use App\Models\Team;
use App\Models\TeamUsage;
use Illuminate\Console\Command;

class ResetMonthlyUsage extends Command
{
    /**
     * @var string
     */
    protected $signature = 'usage:reset-monthly';

    /**
     * @var string
     */
    protected $description = 'Create fresh usage records for the new billing period';

    public function handle(): int
    {
        $periodStart = now()->startOfMonth()->toDateString();
        $periodEnd = now()->endOfMonth()->toDateString();

        $teams = Team::all();
        $created = 0;

        foreach ($teams as $team) {
            TeamUsage::firstOrCreate(
                ['team_id' => $team->id, 'period_start' => $periodStart],
                ['period_end' => $periodEnd],
            );
            $created++;
        }

        $this->info("Created usage records for {$created} teams.");

        return self::SUCCESS;
    }
}
