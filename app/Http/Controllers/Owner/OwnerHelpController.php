<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Actions\Owner\GetHelpPage;
use App\Actions\Team\ResolveTenantMembership;
use App\Http\Controllers\Controller;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Bantuan (BQ-145, owner-portal.md §8.17). Every role (`help.view`), behind the `help` module until it
 * is released (ADR-0021).
 */
class OwnerHelpController extends Controller
{
    use ResolvesOwnerTenant;

    public function index(Request $request, GetHelpPage $getHelpPage, ResolveTenantMembership $membership): View
    {
        return view('owner.help', $getHelpPage->execute($this->resolveTenant(), (string) $membership->execute($request->user())?->role));
    }
}
