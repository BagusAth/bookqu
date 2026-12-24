<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Actions\Schedule\OpenAutomaticSlots;
use App\Actions\Service\CreateService;
use App\Actions\Service\DeleteService;
use App\Actions\Service\GetServiceForm;
use App\Actions\Service\GetServicesPage;
use App\Actions\Service\GetServiceTabCounts;
use App\Actions\Service\ToggleServiceStatus;
use App\Actions\Service\UpdateService;
use App\Domain\Modules\ModuleRelease;
use App\Domain\Subscription\EntitlementRules;
use App\Http\Controllers\Controller;
use App\Http\Requests\Service\StoreServiceRequest;
use App\Http\Requests\Service\UpdateServiceRequest;
use App\Models\Service;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OwnerServiceController extends Controller
{
    use ResolvesOwnerTenant;

    /**
     * The Layanan page (owner-portal.md §8.6): tab Layanan by default, tab Kategori with `?tab=kategori`.
     */
    public function index(Request $request, GetServicesPage $getServicesPage, OwnerAdditionalItemController $addOns, OwnerStaffController $staff): View|RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $showAddOns = ModuleRelease::state('add-ons') === 'released'
            && EntitlementRules::canAccessFeature($tenant->subscription()->with('plan')->first(), 'add-ons')['allowed'];
        if ($request->query('tab') === 'add-ons') {
            abort_unless(ModuleRelease::state('add-ons') === 'released', 404);
            if (! $showAddOns) {
                return redirect()->route('owner.subscription')->with('error', 'Tambahan tersedia mulai paket Basic+.')->with('locked_feature', 'add-ons');
            }

            return $addOns->index($request);
        }

        if ($request->query('tab') === 'staf') {
            return $staff->index($showAddOns);
        }
        if ($request->boolean('buat')) {
            return redirect()->route('owner.services.create');
        }

        $tab = $request->query('tab') === GetServicesPage::TAB_CATEGORIES ? GetServicesPage::TAB_CATEGORIES : GetServicesPage::TAB_SERVICES;

        return view('owner.services', array_merge(
            $getServicesPage->execute($tenant, $request->only(['katakunci', 'category', 'search', 'status', 'sort'])),
            ['tenant' => $tenant, 'activeTab' => $tab, 'showAddOns' => $showAddOns, 'tabCounts' => app(GetServiceTabCounts::class)->execute($tenant)],
        ));
    }

    public function create(GetServiceForm $getServiceForm): View
    {
        return view('owner.service-form', $getServiceForm->execute($this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.')));
    }

    public function edit(int $program, GetServiceForm $getServiceForm): View
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');

        return view('owner.service-form', $getServiceForm->execute($tenant, Service::where('idtenant', $tenant->id)->findOrFail($program)));
    }

    /**
     * The former programs page moved to Layanan (owner-portal.md §8.6).
     */
    public function legacyIndex(Request $request): RedirectResponse
    {
        return redirect()->route('owner.services', $request->query(), 301);
    }

    /**
     * Simpan program baru.
     */
    public function store(StoreServiceRequest $request, CreateService $createService, OpenAutomaticSlots $openAutomaticSlots): RedirectResponse
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan.');
        }

        $service = $createService->execute(
            $tenant,
            $request->validated(),
            $request->file('cover_image')
        );

        $redirectRoute = 'owner.services';

        return redirect()->route($redirectRoute)->with('sukses', 'Layanan "'.$service->namalayanan.'" berhasil ditambahkan!'.OpenAutomaticSlots::notice($openAutomaticSlots->afterSaving($tenant, $service)));
    }

    /**
     * Update program.
     */
    public function update(UpdateServiceRequest $request, $program, UpdateService $updateService, OpenAutomaticSlots $openAutomaticSlots): RedirectResponse
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan.');
        }

        $service = $updateService->execute(
            $tenant,
            $program,
            $request->validated(),
            $request->file('cover_image'),
            $request->input('remove_image') === '1'
        );

        $redirectRoute = 'owner.services';

        return redirect()->route($redirectRoute)->with('sukses', 'Layanan "'.$service->namalayanan.'" berhasil diperbarui!'.OpenAutomaticSlots::notice($openAutomaticSlots->afterSaving($tenant, $service)));
    }

    /**
     * Hapus program.
     */
    public function destroy($program, DeleteService $deleteService): RedirectResponse
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan.');
        }

        $namalayanan = $deleteService->execute($tenant, $program);

        $redirectRoute = 'owner.services';

        return redirect()->route($redirectRoute)->with('sukses', 'Layanan "'.$namalayanan.'" berhasil dihapus!');
    }

    /**
     * Toggle status aktif program.
     */
    public function toggleStatus($id, ToggleServiceStatus $toggleServiceStatus): RedirectResponse
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan.');
        }

        $service = $toggleServiceStatus->execute($tenant, $id);
        $statusText = $service->is_active ? 'diaktifkan' : 'dinonaktifkan';

        $redirectRoute = 'owner.services';

        return redirect()->route($redirectRoute)->with('sukses', 'Layanan "'.$service->namalayanan.'" berhasil '.$statusText.'!');
    }
}
