@extends('owner.layouts.app')

@section('title', 'Pengaturan')

{{-- Pengaturan (owner-portal.md §8.14): one tab per page view, each saved on its own. Tabs and access come from GetOwnerSettings. --}}

@section('content')
<div class="bq-page">
    <x-owner.page-header title="Pengaturan" purpose="Tiap bagian disimpan sendiri-sendiri." lift />
    <x-owner.tabs :tabs="$tabs" :active="$tab" label="Bagian pengaturan" :base-url="isset($credential) ? route('owner.settings') : null" />
    <section role="tabpanel" aria-label="{{ $tabs[$tab] }}" class="grid grid-cols-[minmax(0,1fr)] gap-4">
        @include('owner.settings.'.(['tim' => 'team', 'integrasi' => 'integrations'][$tab] ?? $tab))
    </section>
</div>
@endsection
