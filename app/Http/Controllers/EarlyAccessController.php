<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\EarlyAccess\CreateEarlyAccessSignup;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Actions\Subscription\GetPublicPlanCards;
use App\Actions\Subscription\StartAccountPlan;
use App\Domain\EarlyAccess\EarlyAccessWindow;
use App\Domain\Subscription\PlanCapability;
use App\Http\Requests\EarlyAccess\StoreEarlyAccessSignupRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Public early access page and its sign-up form (BQ-175, FR-PUBLIC-009).
 */
class EarlyAccessController extends Controller
{
    /** Session key with the visitor's own sign-up data, which fills the registration form until an account exists. */
    public const PREFILL_KEY = 'early_access_prefill';

    /** Features named in the comparison of the trial with the plan that follows it. */
    private const COMPARED_FEATURES = ['promos', PlanCapability::FEATURE_ANALYTICS, 'custom-domain'];

    public function show(Request $request, GetPublicPlanCards $planCards): View
    {
        return view('public.early-access', [
            'registered' => $this->ownSignup($request),
            'isKnownEmail' => $request->session()->get('errors')?->first('email') === CreateEarlyAccessSignup::ALREADY_SIGNED_UP,
            'isOpen' => EarlyAccessWindow::isOpen(),
            'closesAtLabel' => EarlyAccessWindow::label(EarlyAccessWindow::closesAt()),
            'trialDays' => CreateTrialSubscription::DAYS,
            'plans' => array_column($planCards->execute($request->user())['planCards'], null, 'key'),
            'lockedFeatures' => $this->lockedAfterTrial(),
        ]);
    }

    /** @return list<string> compared features that Premium has and Basic does not */
    private function lockedAfterTrial(): array
    {
        return array_values(array_filter(
            self::COMPARED_FEATURES,
            fn (string $feature): bool => PlanCapability::has(PlanCapability::PREMIUM, $feature) && ! PlanCapability::has(PlanCapability::BASIC, $feature),
        ));
    }

    /**
     * The sign-up this browser made, until its account exists. `?baru=1` offers the form again, for a shared device.
     *
     * @return array{business_name: string, business_type: string, email: string}|null
     */
    private function ownSignup(Request $request): ?array
    {
        $signup = $request->session()->get('early_access_registered');
        if ($signup !== null || $request->boolean('baru')) {
            return $signup;
        }

        $signup = $request->session()->get(self::PREFILL_KEY);

        return $signup !== null && StartAccountPlan::hasEarlyAccess($signup['email'])
            ? Arr::only($signup, ['business_name', 'business_type', 'email'])
            : null;
    }

    public function store(StoreEarlyAccessSignupRequest $request, CreateEarlyAccessSignup $createSignup): RedirectResponse
    {
        $formUrl = route('early-access').'#daftar';

        $signup = $request->safe()->only(['full_name', 'business_name', 'business_type', 'email', 'whatsapp_number']);

        try {
            $createSignup->execute($signup);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($formUrl);
        }

        $request->session()->put(self::PREFILL_KEY, $signup);

        return redirect()->to($formUrl)
            ->with('early_access_registered', $request->safe()->only(['business_name', 'business_type', 'email']));
    }
}
