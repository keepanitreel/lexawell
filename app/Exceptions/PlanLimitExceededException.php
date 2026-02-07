<?php

namespace App\Exceptions;

use RuntimeException;

class PlanLimitExceededException extends RuntimeException
{
    public function __construct(
        public readonly string $limitType,
        public readonly int $currentUsage,
        public readonly int $limit,
    ) {
        parent::__construct(
            "You've reached your {$limitType} limit ({$currentUsage}/{$limit}). Upgrade your plan to continue.",
        );
    }
}
