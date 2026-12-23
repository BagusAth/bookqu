@extends('layouts.owner-layout')

@section('title', 'Pembayaran')

{{--
    Pembayaran (owner-portal.md §8.12): the balance with its movements, customer payments, payout accounts and how the money
    travels. Pemilik only. Data from App\Actions\Owner\GetPaymentsPage; balance changes stay in the payout, payment lifecycle
    and ledger actions. No gateway settings (D-016). Asking for a payout and saving an account happen on the page itself.
--}}

@php
    $rupiah = fn (float|int $value): string => \App\Support\Rupiah::format($value);
    $counts = $summary['counts'];
    [$title, $purpose] = match ($activeTab) {
        'transaksi' => ['Transaksi', $counts['sukses'].' berhasil, '.$counts['pending'].' menunggu, '.$counts['gagal'].' tidak jadi dibayar.'],
        'rekening' => ['Rekening pencairan', $accounts->count().' dari '.$maxAccounts.' rekening. Mengubahnya butuh kata sandi, dan kami kirim email pemberitahuan.'],
        'cara' => ['Perjalanan uang Anda', 'Tidak ada yang perlu diatur di sini.'],
        default => ['Pembayaran', 'Uang yang masuk, saldo Anda, dan kapan bisa dicairkan.'],
    };
@endphp

@section('content')
<div class="bq-page">
    <x-owner.page-header :title="$title" :purpose="$purpose" lift>
        @if ($activeTab === 'rekening' && $accounts->isNotEmpty() && $accounts->count() < $maxAccounts)
            <x-slot:action><x-ui.button variant="primary" icon="plus" id="payout-account-create" x-data x-on:click="$dispatch('edit-payout-account', { trigger: $el })">Tambah rekening</x-ui.button></x-slot:action>
        @endif
    </x-owner.page-header>

    <x-owner.tabs :tabs="\App\Actions\Owner\GetPaymentsPage::TABS" :active="$activeTab" :base-url="route('owner.payments')" :counts="$accounts->isNotEmpty() ? ['rekening' => $accounts->count()] : []" label="Bagian halaman Pembayaran" />

    @include('owner.partials.payments.'.match ($activeTab) { 'transaksi' => 'transactions', 'rekening' => 'accounts', 'cara' => 'how', default => 'balance' })
</div>
@endsection
