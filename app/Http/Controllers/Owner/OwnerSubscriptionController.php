<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Actions\Subscription\GetSubscriptionOverview;
use App\Actions\Subscription\RedeemTrialCode;
use App\Actions\Subscription\StartEarlyAccessTrial;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OwnerSubscriptionController extends Controller
{
    use ResolvesOwnerTenant;

    /**
     * Halaman subscription management.
     */
    public function index(GetSubscriptionOverview $getOverview)
    {
        $tenant = $this->resolveTenant();
        $user = auth()->user();

        if (! $tenant) {
            $tenant = new Tenant;
            if ($user) {
                $tenant->setRelation('user', $user);
            }
            $overview = $getOverview->execute(null);
        } else {
            $overview = $getOverview->execute($tenant);
        }

        return view('owner.subscription', array_merge(['tenant' => $tenant], $overview));
    }

    public function redeemTrialCode(Request $request, RedeemTrialCode $redeemTrialCode): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404);
        $data = $request->validate(['kode' => ['required', 'string', 'max:40']]);

        return $this->premiumStarted($redeemTrialCode->execute($tenant, $data['kode']));
    }

    /** The early access trial for an account from before the free plan (D-038 point 2). */
    public function startEarlyAccessTrial(StartEarlyAccessTrial $startTrial): RedirectResponse
    {
        return $this->premiumStarted($startTrial->execute($this->resolveTenant() ?? abort(404)));
    }

    private function premiumStarted(Subscription $subscription): RedirectResponse
    {
        return redirect()->route('owner.subscription')
            ->with('sukses', 'Premium aktif sampai '.$subscription->trial_berakhir?->locale('id')->translatedFormat('j F Y').'.');
    }
}
