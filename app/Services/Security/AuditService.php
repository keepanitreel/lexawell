<?php

namespace App\Services\Security;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(string $action, ?Model $auditable = null, array $metadata = []): void
    {
        $user = Auth::user();
        $team = $user?->currentTeam();

        if (! $team) {
            return;
        }

        AuditLog::withoutGlobalScopes()->create([
            'team_id' => $team->id,
            'user_id' => $user?->id,
            'action' => $action,
            'auditable_type' => $auditable ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable?->getKey(),
            'metadata' => ! empty($metadata) ? $metadata : null,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    public function logCreated(Model $model, string $action = ''): void
    {
        $action = $action ?: class_basename($model).'.created';

        $this->log(strtolower($action), $model);
    }

    public function logUpdated(Model $model, string $action = ''): void
    {
        $action = $action ?: class_basename($model).'.updated';
        $changes = $model->getChanges();
        $original = array_intersect_key($model->getOriginal(), $changes);

        $this->log(strtolower($action), $model, [
            'old' => $original,
            'new' => $changes,
        ]);
    }

    public function logDeleted(Model $model, string $action = ''): void
    {
        $action = $action ?: class_basename($model).'.deleted';

        $this->log(strtolower($action), $model);
    }
}
