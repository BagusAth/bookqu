<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTrialCodeRequest;
use App\Models\TrialCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Promo codes that give a Premium trial (FR-SUB-015). */
final class AdminTrialCodeController extends Controller
{
    public function index(): View
    {
        return view('admin.trial-codes', ['codes' => TrialCode::query()->latest('id')->paginate(25)]);
    }

    public function store(StoreTrialCodeRequest $request): RedirectResponse
    {
        $code = TrialCode::create($request->trialCode());

        return redirect()->route('admin.trial-codes')->with('sukses', 'Kode '.$code->code.' siap dipakai.');
    }

    public function disable(TrialCode $trialCode): RedirectResponse
    {
        $trialCode->update(['disabled_at' => $trialCode->disabled_at ?? now()]);

        return redirect()->route('admin.trial-codes')->with('sukses', 'Kode '.$trialCode->code.' dimatikan. Uji coba yang sudah berjalan tidak berubah.');
    }
}
