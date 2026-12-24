<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Actions\Voucher\CreateVoucher;
use App\Actions\Voucher\DeleteVoucher;
use App\Actions\Voucher\GetPromoForm;
use App\Actions\Voucher\GetVouchersPage;
use App\Actions\Voucher\ToggleVoucherStatus;
use App\Actions\Voucher\UpdateVoucher;
use App\Http\Controllers\Controller;
use App\Http\Requests\Voucher\StoreVoucherRequest;
use App\Http\Requests\Voucher\UpdateVoucherRequest;
use App\Models\Voucher;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OwnerVoucherController extends Controller
{
    use ResolvesOwnerTenant;

    public function legacyIndex(Request $request): RedirectResponse
    {
        return redirect()->route('owner.promos', $request->query(), 301);
    }

    public function create(Request $request, GetPromoForm $getPromoForm): View
    {
        return view('owner.promo-form', $getPromoForm->execute($this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.'), null, $request->boolean('sepi')));
    }

    public function edit(int $id, GetPromoForm $getPromoForm): View
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');

        return view('owner.promo-form', $getPromoForm->execute($tenant, Voucher::where('idtenant', $tenant->id)->findOrFail($id)));
    }

    public function index(Request $request, GetVouchersPage $getVouchersPage): View|RedirectResponse
    {
        if ($request->boolean('buat')) {
            return redirect()->route('owner.promos.create');
        }

        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');

        return view('owner.vouchers', $getVouchersPage->execute(
            $tenant,
            is_string($request->query('search')) ? $request->query('search') : '',
            is_string($request->query('tab')) ? $request->query('tab') : '',
        ));
    }

    public function store(StoreVoucherRequest $request, CreateVoucher $createVoucher): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $voucher = $createVoucher->execute($tenant, $request->validated());

        return redirect()->route('owner.promos')->with('sukses', 'Promo '.$voucher->code.' dibuat.');
    }

    public function update(UpdateVoucherRequest $request, int $id, UpdateVoucher $updateVoucher): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $voucher = $updateVoucher->execute($tenant, $id, $request->validated());

        return redirect()->route('owner.promos')->with('sukses', 'Promo '.$voucher->code.' disimpan.');
    }

    public function destroy(int $id, DeleteVoucher $deleteVoucher): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $code = $deleteVoucher->execute($tenant, $id);

        return redirect()->route('owner.promos')->with('sukses', 'Promo '.$code.' dihapus.');
    }

    public function toggleStatus(int $id, ToggleVoucherStatus $toggleVoucherStatus): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $voucher = $toggleVoucherStatus->execute($tenant, $id);
        $statusText = $voucher->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('owner.promos')->with('sukses', 'Promo '.$voucher->code.' '.$statusText.'.');
    }
}
