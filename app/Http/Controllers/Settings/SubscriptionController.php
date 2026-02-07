<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\Billing\PlanLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function show(Request $request, PlanLimitService $planLimitService): Response
    {
        $team = $request->user()->currentTeam();
        $usage = $planLimitService->getUsage($team);

        $plans = collect(config('plans'))->map(fn (array $plan, string $key) => [
            'key' => $key,
            'name' => $plan['name'],
            'limits' => $plan['limits'],
        ])->values()->all();

        return Inertia::render('settings/Subscription', [
            'currentPlan' => $team->plan ?? 'free',
            'usage' => $usage['usage'],
            'plans' => $plans,
            'subscribed' => $team->subscribed('default'),
        ]);
    }

    public function checkout(Request $request, string $plan): RedirectResponse
    {
        $team = $request->user()->currentTeam();
        $priceId = config("plans.{$plan}.stripe_price_id");

        if (! $priceId) {
            return back()->with('error', 'Invalid plan selected.');
        }

        return $team->newSubscription('default', $priceId)
            ->checkout([
                'success_url' => route('subscription.show').'?checkout=success',
                'cancel_url' => route('subscription.show').'?checkout=cancelled',
            ])
            ->redirect();
    }

    public function portal(Request $request): RedirectResponse
    {
        $team = $request->user()->currentTeam();

        return $team->redirectToBillingPortal(route('subscription.show'));
    }
}
