<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Actions\Staff\DeleteStaff;
use App\Actions\Staff\GetStaffPage;
use App\Actions\Staff\PutStaffFirst;
use App\Actions\Staff\SaveStaff;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\SaveStaffRequest;
use App\Models\Staff;
use App\Models\Tenant;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Layanan → Staf (BQ-181 part 5, owner-portal.md §8.6). */
class OwnerStaffController extends Controller
{
    use ResolvesOwnerTenant;

    /** Rendered by OwnerProgramController for the staff tab of Layanan. */
    public function index(bool $showAddOns): View
    {
        return view('owner.staff', app(GetStaffPage::class)->execute($this->tenant()) + ['showAddOns' => $showAddOns]);
    }

    public function store(SaveStaffRequest $request, SaveStaff $action): RedirectResponse
    {
        $staff = $action->execute($this->tenant(), $request->staffData());

        return $this->backToStaff($staff->name.' ditambahkan.');
    }

    public function update(SaveStaffRequest $request, Staff $staff, SaveStaff $action): RedirectResponse
    {
        $action->execute($this->tenant(), $request->staffData(), $staff);

        return $this->backToStaff($staff->name.' diperbarui.');
    }

    public function first(Staff $staff, PutStaffFirst $action): RedirectResponse
    {
        $action->execute($this->tenant(), $staff);

        return $this->backToStaff($staff->name.' sekarang di urutan pertama.');
    }

    public function destroy(Staff $staff, DeleteStaff $action): RedirectResponse
    {
        $action->execute($this->tenant(), $staff);

        return $this->backToStaff($staff->name.' dihapus.');
    }

    private function backToStaff(string $message): RedirectResponse
    {
        return redirect()->route('owner.services', ['tab' => 'staf'])->with('sukses', $message);
    }

    private function tenant(): Tenant
    {
        return $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
    }
}
