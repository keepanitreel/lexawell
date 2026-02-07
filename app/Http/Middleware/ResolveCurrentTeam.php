<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ResolveCurrentTeam
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $teamId = session('current_team_id');
        $team = null;

        if ($teamId) {
            $team = $user->teams()->find($teamId);
        }

        if (! $team) {
            $team = $user->teams()->first();
        }

        if ($team) {
            session(['current_team_id' => $team->id]);

            Inertia::share('currentTeam', [
                'id' => $team->id,
                'name' => $team->name,
                'slug' => $team->slug,
                'personal_team' => $team->personal_team,
            ]);
        }

        return $next($request);
    }
}
