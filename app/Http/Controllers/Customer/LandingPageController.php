<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Actions\Integrations\GetOwnerIntegrations;
use App\Actions\Tenant\GetLandingPage;
use App\Support\CustomerBookingRoutes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The home of a business's own domain (D-035, FR-PUBLIC-007): its published landing page,
 * or a temporary redirect to the booking page while there is none to show.
 */
final class LandingPageController extends StorefrontBookingController
{
    public function show(Request $request, string $slug_usaha, GetLandingPage $getLandingPage, GetOwnerIntegrations $getOwnerIntegrations): View|RedirectResponse
    {
        $tenant = $this->resolveTenant($slug_usaha) ?? abort(404);
        $landing = $getLandingPage->published($tenant);

        if ($landing === null) {
            // Campaign parameters follow the visitor; they never become route parameters.
            $query = $request->getQueryString();

            return redirect()->to(CustomerBookingRoutes::url('customer.booking.program', $slug_usaha).($query === null ? '' : '?'.$query));
        }

        return view('customer.landing', [
            'tenant' => $tenant,
            'landing' => $landing,
            'tracking' => $getOwnerIntegrations->storefront($tenant),
        ]);
    }
}
