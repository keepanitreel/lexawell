<?php

namespace App\Services\Billing;

use App\Exceptions\PlanLimitExceededException;
use App\Models\DataSource;
use App\Models\Team;
use App\Models\TeamUsage;

class PlanLimitService
{
    /**
     * Check if the team can perform the given action.
     */
    public function check(Team $team, string $action): bool
    {
        $limits = $this->getLimitsForPlan($team->plan ?? 'free');
        $usage = TeamUsage::currentForTeam($team);

        return match ($action) {
            'send_message' => $this->isWithinLimit($usage->messages_sent, $limits['messages_per_month']),
            'upload_file' => $this->isWithinLimit($usage->data_sources_count, $limits['file_uploads']),
            'add_data_source' => $this->isWithinDataSourceLimit($team, $limits['data_sources']),
            'add_member' => $this->isWithinMemberLimit($team, $limits['members']),
            'create_task_group' => $this->isWithinLimit(0, $limits['task_groups']),
            default => true,
        };
    }

    /**
     * Enforce a plan limit — throws if the team cannot perform the action.
     *
     * @throws PlanLimitExceededException
     */
    public function enforce(Team $team, string $action): void
    {
        $limits = $this->getLimitsForPlan($team->plan ?? 'free');
        $usage = TeamUsage::currentForTeam($team);

        match ($action) {
            'send_message' => $this->enforceSingleLimit(
                'messages per month',
                $usage->messages_sent,
                $limits['messages_per_month'],
            ),
            'upload_file' => $this->enforceSingleLimit(
                'file uploads',
                $usage->data_sources_count,
                $limits['file_uploads'],
            ),
            'add_data_source' => $this->enforceSingleLimit(
                'data sources',
                $this->countDataSources($team),
                $limits['data_sources'],
            ),
            'add_member' => $this->enforceSingleLimit(
                'team members',
                $team->users()->count(),
                $limits['members'],
            ),
            'create_task_group' => $this->enforceSingleLimit(
                'task groups',
                0,
                $limits['task_groups'],
            ),
            default => null,
        };
    }

    /**
     * Get current usage stats for a team.
     *
     * @return array{plan: string, usage: array<string, array{current: int, limit: int|null}> }
     */
    public function getUsage(Team $team): array
    {
        $limits = $this->getLimitsForPlan($team->plan ?? 'free');
        $usage = TeamUsage::currentForTeam($team);

        return [
            'plan' => $team->plan ?? 'free',
            'usage' => [
                'messages' => [
                    'current' => $usage->messages_sent,
                    'limit' => $limits['messages_per_month'],
                ],
                'storage' => [
                    'current' => $usage->storage_bytes,
                    'limit' => $limits['storage_mb'] ? $limits['storage_mb'] * 1024 * 1024 : null,
                ],
                'data_sources' => [
                    'current' => $this->countDataSources($team),
                    'limit' => $limits['data_sources'],
                ],
                'members' => [
                    'current' => $team->users()->count(),
                    'limit' => $limits['members'],
                ],
            ],
        ];
    }

    /**
     * Get the limits for a given plan.
     *
     * @return array{members: int|null, messages_per_month: int|null, file_uploads: int|null, storage_mb: int|null, data_sources: int|null, task_groups: int|null, tools: string}
     */
    public function getLimitsForPlan(string $plan): array
    {
        return config("plans.{$plan}.limits", config('plans.free.limits'));
    }

    private function isWithinLimit(int $current, ?int $limit): bool
    {
        if ($limit === null) {
            return true;
        }

        return $current < $limit;
    }

    private function isWithinDataSourceLimit(Team $team, ?int $limit): bool
    {
        if ($limit === null) {
            return true;
        }

        return $this->countDataSources($team) < $limit;
    }

    private function isWithinMemberLimit(Team $team, ?int $limit): bool
    {
        if ($limit === null) {
            return true;
        }

        return $team->users()->count() < $limit;
    }

    private function countDataSources(Team $team): int
    {
        return DataSource::withoutGlobalScopes()
            ->where('team_id', $team->id)
            ->count();
    }

    /**
     * @throws PlanLimitExceededException
     */
    private function enforceSingleLimit(string $label, int $current, ?int $limit): void
    {
        if ($limit === null) {
            return;
        }

        if ($current >= $limit) {
            throw new PlanLimitExceededException($label, $current, $limit);
        }
    }
}
