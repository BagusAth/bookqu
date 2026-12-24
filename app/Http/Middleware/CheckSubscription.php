<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Subscription\EntitlementRules;
use App\Models\Subscription;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$features): Response
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        abort_if($tenantId === null, 403);

        /** @var Subscription|null $subscription */
        $subscription = Subscription::with('plan')->where('idtenant', $tenantId)->latest('id')->first();

        // Feature gating via centralized EntitlementRules
        if (! empty($features)) {
            foreach ($features as $feature) {
                $decision = EntitlementRules::canAccessFeature($subscription, (string) $feature);
                if (! $decision['allowed']) {
                    $refusal = redirect()->route('owner.subscription')->with('error', $decision['message']);

                    // Opening a page: Paket & Tagihan explains what the page does instead of a passing message.
                    return $request->isMethod('GET') ? $refusal->with('locked_feature', (string) $feature) : $refusal;
                }
            }
        }

        return $next($request);
    }
}
