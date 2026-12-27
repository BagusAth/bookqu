<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RegisterOwner;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Actions\Subscription\StartAccountPlan;
use App\Domain\EarlyAccess\EarlyAccessWindow;
use App\Domain\Subscription\PlanCapability;
use App\Http\Controllers\Controller;
use App\Http\Controllers\EarlyAccessController;
use App\Http\Requests\Auth\RegisterRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view, filled with the visitor's own early access sign-up if there is one.
     */
    public function create(Request $request): View
    {
        $signup = $request->session()->get(EarlyAccessController::PREFILL_KEY);
        $hasEarlyAccess = $signup !== null && StartAccountPlan::hasEarlyAccess($signup['email']);
        $plan = $request->old('plan', $request->query('plan'));

        return view('auth.register', [
            'prefill' => $signup === null ? [] : [
                'name' => $signup['full_name'],
                'email' => $signup['email'],
                'nama_bisnis' => $signup['business_name'],
                'jenis_bisnis' => $signup['business_type'],
                'nomorhp' => $signup['whatsapp_number'],
            ],
            'earlyAccessEmail' => $hasEarlyAccess ? $signup['email'] : null,
            'offersEarlyAccess' => ! $hasEarlyAccess
                && is_string($plan)
                && in_array(strtolower(trim($plan)), [PlanCapability::PREMIUM, PlanCapability::BASIC_PLUS], true)
                && EarlyAccessWindow::isOpen(),
            'trialDays' => CreateTrialSubscription::DAYS,
        ]);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request, RegisterOwner $registerOwner): RedirectResponse
    {
        ['user' => $user, 'tenant' => $tenant] = $registerOwner->execute($request->validated());

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget(EarlyAccessController::PREFILL_KEY);
        $request->session()->put('current_tenant_id', $tenant->id);
        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice');
    }
}
