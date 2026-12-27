<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\EarlyAccess\CreateEarlyAccessSignup;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Domain\EarlyAccess\EarlyAccessWindow;
use App\Http\Requests\EarlyAccess\StoreEarlyAccessSignupRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Public early access page and its sign-up form (BQ-175, FR-PUBLIC-009).
 */
class EarlyAccessController extends Controller
{
    /** Session key with the visitor's own sign-up data, which fills the registration form until an account exists. */
    public const PREFILL_KEY = 'early_access_prefill';

    public function show(): View
    {
        return view('public.early-access', [
            'isOpen' => EarlyAccessWindow::isOpen(),
            'closesAtLabel' => EarlyAccessWindow::label(EarlyAccessWindow::closesAt()),
            'trialDays' => CreateTrialSubscription::DAYS,
        ]);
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
