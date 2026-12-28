<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Actions\AdditionalItem\CreateAdditionalItem;
use App\Actions\AdditionalItem\DeleteAdditionalItem;
use App\Actions\AdditionalItem\GetAdditionalItemsPage;
use App\Actions\AdditionalItem\ToggleAdditionalItemStatus;
use App\Actions\AdditionalItem\UpdateAdditionalItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdditionalItem\StoreAdditionalItemRequest;
use App\Http\Requests\AdditionalItem\UpdateAdditionalItemRequest;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OwnerAdditionalItemController extends Controller
{
    use ResolvesOwnerTenant;

    /** Rendered by OwnerServiceController for the add-ons tab of Layanan. */
    public function index(Request $request): View
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');

        return view('owner.services.add-ons', app(GetAdditionalItemsPage::class)->execute(
            $tenant,
            is_string($request->query('search')) ? $request->query('search') : '',
            is_string($request->query('stok')) ? $request->query('stok') : '',
        ));
    }

    public function store(StoreAdditionalItemRequest $request, CreateAdditionalItem $createAdditionalItem): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $item = $createAdditionalItem->execute($tenant, $request->validated());

        return $this->backToAddOns('Tambahan "'.$item->name.'" ditambahkan.');
    }

    public function update(UpdateAdditionalItemRequest $request, int $id, UpdateAdditionalItem $updateAdditionalItem): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $item = $updateAdditionalItem->execute($tenant, $id, $request->validated());

        return $this->backToAddOns('Tambahan "'.$item->name.'" diperbarui.');
    }

    public function destroy(int $id, DeleteAdditionalItem $deleteAdditionalItem): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $name = $deleteAdditionalItem->execute($tenant, $id);

        return $this->backToAddOns('Tambahan "'.$name.'" dihapus.');
    }

    public function toggleStatus(int $id, ToggleAdditionalItemStatus $toggleAdditionalItemStatus): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $item = $toggleAdditionalItemStatus->execute($tenant, $id);
        $statusText = $item->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return $this->backToAddOns('Tambahan "'.$item->name.'" '.$statusText.'.');
    }

    private function backToAddOns(string $message): RedirectResponse
    {
        return redirect()->to(route('owner.services', ['tab' => 'add-ons']))->with('sukses', $message);
    }
}
