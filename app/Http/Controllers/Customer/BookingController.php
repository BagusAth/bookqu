<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Booking\GetNextOpenDays;
use App\Actions\Booking\StorefrontCheckoutState;
use App\Actions\Integrations\GetOwnerIntegrations;
use App\Actions\Tenant\GetLandingPage;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\SubscriptionUsage;
use App\Models\Service;
use App\Models\Subscription;
use App\Support\CustomerBookingRoutes;
use App\Support\Rupiah;
use App\Support\ServiceCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class BookingController extends StorefrontBookingController
{
    public function showServiceSelection(?string $slug_usaha = null)
    {
        $tenant = $this->resolveTenant((string) ($slug_usaha ?? request()->route('slug_usaha')));

        if (! $tenant) {
            abort(404);
        }

        $servicesData = Cache::remember(ServiceCache::listKey($tenant->id), now()->addSeconds(3600), function () use ($tenant) {
            return Service::query()
                ->where('idtenant', $tenant->id)
                ->where('is_active', true)
                ->orderByDesc('is_popular')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (Service $service) => $service->getAttributes())
                ->all();
        });

        $services = Service::hydrate($servicesData);
        $services->load('category');
        $services = $services->filter(fn (Service $service) => $service->hasActiveFulfillment());

        $servicesPayload = $services->map(function (Service $service) {
            $priceLabel = Rupiah::format($service->harga);

            return [
                'id' => $service->id,
                'category_id' => $service->idcategory ? (int) $service->idcategory : null,
                'category_name' => $service->category?->name,
                'name' => $service->namalayanan,
                'price' => (float) $service->harga,
                'price_label' => $priceLabel,
                'price_unit' => $service->satuan_harga ?: 'sesi',
                'duration' => (int) ($service->durasi ?? 60),
                'duration_unit' => $service->satuan_durasi ?: 'menit',
            ];
        })->values();

        $serviceImages = $services->mapWithKeys(fn (Service $service) => [$service->id => $service->picture_url])->all();
        $servicePrices = $servicesPayload->pluck('price_label', 'id')->all();

        // FR-CATEGORY-006: the public page follows the owner's display order.
        $categories = $services->pluck('category')->filter(fn ($cat) => $cat && $cat->is_active)->unique('id')
            ->sortBy([['sort_order', 'asc'], ['name', 'asc']])->values();
        $pendingCheckout = app(StorefrontCheckoutState::class)->pending($tenant);

        $subscription = Subscription::with('plan')->where('idtenant', $tenant->id)->latest('id')->first();
        $acceptsOnlineBookings = EntitlementRules::isUnlimitedBooking($subscription)
            || EntitlementRules::canCreateBooking($subscription, SubscriptionUsage::countOnlineBookings((int) $tenant->id, withHolds: true))['allowed'];
        $nextOpenDays = $acceptsOnlineBookings
            ? app(GetNextOpenDays::class)->execute($tenant, array_values(array_map('intval', $services->modelKeys())))
            : [];
        // BQ-154: a published landing page of a Pro business opens the storefront home.
        $landing = app(GetLandingPage::class)->published($tenant, $subscription);

        $tracking = app(GetOwnerIntegrations::class)->storefront($tenant);

        return view('customer.booking.service-selection', compact('tenant', 'services', 'servicesPayload', 'serviceImages', 'servicePrices', 'categories', 'pendingCheckout', 'acceptsOnlineBookings', 'nextOpenDays', 'landing', 'tracking'));
    }

    public function selectService(Request $request, string $slug_usaha)
    {
        $tenant = $this->resolveTenant($slug_usaha);

        if (! $tenant) {
            abort(404);
        }

        $validated = $request->validate([
            'service_id' => ['required', 'integer'],
        ]);

        $service = $this->resolveService($tenant->id, (int) $validated['service_id']);

        if (! $service || ! $service->hasActiveFulfillment()) {
            return CustomerBookingRoutes::route('customer.booking.program', $slug_usaha)
                ->withErrors(['service' => 'Layanan ini sedang tidak tersedia karena staf atau sumber daya tidak aktif.']);
        }

        $this->drafts->start($tenant->id, $service->id);

        return CustomerBookingRoutes::route('customer.booking.schedule', $slug_usaha);
    }
}
