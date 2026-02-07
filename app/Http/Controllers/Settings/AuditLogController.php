<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $team = $request->user()->currentTeam();

        abort_unless($team && $team->plan === 'business', 403, 'Audit logs are only available on the Business plan.');

        $role = $team->users()->where('user_id', $request->user()->id)->first()?->pivot?->role;
        abort_unless(in_array($role, ['owner', 'admin']), 403, 'Only team owners and admins can view audit logs.');

        $query = AuditLog::query()
            ->with('user:id,name,email')
            ->latest()
            ->limit(100);

        if ($request->has('action') && $request->input('action') !== '') {
            $query->where('action', $request->input('action'));
        }

        $logs = $query->get();

        $actionTypes = AuditLog::query()
            ->distinct()
            ->pluck('action')
            ->sort()
            ->values();

        return Inertia::render('settings/AuditLog', [
            'logs' => $logs,
            'actionTypes' => $actionTypes,
            'currentFilter' => $request->input('action', ''),
        ]);
    }
}
