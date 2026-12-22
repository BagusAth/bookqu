@extends('layouts.admin-layout')

@section('title', 'Transfer refund')

@section('content')
    <x-owner.page-header :back="route('admin.refunds')" back-label="refund" title="Transfer refund #{{ $refund->id }}"
        purpose="Transfer jumlah ini ke rekening di bawah, lalu catat referensinya di halaman refund." />

    <x-ui.panel class="max-w-lg">
        <p class="bq-num font-bq-display text-bq-figure-small font-semibold text-bq-ink">{{ \App\Support\Rupiah::format($refund->jumlah) }}</p>
        <dl class="mt-4 grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] items-center gap-x-4 gap-y-2 rounded-bq-panel bg-bq-background p-4 text-bq-form">
            <dt class="text-bq-text-muted">Bank</dt>
            <dd>{{ $account->bank_nama }}</dd>
            <dt class="text-bq-text-muted">Nomor rekening</dt>
            <dd class="bq-num flex flex-wrap items-center gap-x-2 text-lg font-bold">{{ $account->nomor_rekening }} <x-admin.copy :value="$account->nomor_rekening" label="nomor rekening" /></dd>
            <dt class="text-bq-text-muted">Atas nama</dt>
            <dd>{{ $account->nama_pemilik_rekening }}</dd>
        </dl>
    </x-ui.panel>
@endsection
