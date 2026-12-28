@extends('owner.layouts.app')

@section('title', 'Layanan')

{{--
    Layanan (BQ-132, owner-portal.md §8.6): tab Layanan (services, usage meter) and tab Kategori.
    Data comes from App\Actions\Service\GetServicesPage; this view only renders it.
--}}

@php
    $isServicesTab = $activeTab === 'layanan';
    $oldForm = $errors->any() ? (string) old('_form') : '';
    $isCategoryForm = str_starts_with($oldForm, 'category-');
    $categoryUpdateUrl = route('owner.categories.update', ['id' => '__ID__']);
    $categoryDestroyUrl = route('owner.categories.destroy', ['id' => '__ID__']);
@endphp

@section('content')
@if ($isServicesTab)
<div class="bq-page">
    <x-owner.page-header lift :title="$usage['used'] === 0 ? 'Layanan' : $usage['used'].' layanan'.($usage['active'] === $usage['used'] ? ' aktif' : ', '.$usage['active'].' aktif')" :purpose="$usage['used'] === 0 ? 'Apa yang bisa dipesan pelanggan.' : (request('tampil') === 'daftar' ? 'Harga, durasi, dan slot tiap layanan.' : 'Nama, gambar, dan harga di sini yang dilihat pelanggan.')">
        @if ($usage['canCreate'] && $usage['used'] > 0)
            <x-slot:action><x-ui.button :href="route('owner.services.create')" id="service-create-button" variant="primary" icon="plus">Tambah layanan</x-ui.button></x-slot:action>
        @endif
    </x-owner.page-header>
    @include('owner.services.tabs', ['active' => $activeTab])
    @include('owner.services.services')
</div>
@else
<div class="bq-page" x-data="{
    category: {},
    blankCategory() {
        return { id: null, name: '', description: '', color: 'purple', sort_order: @js(count($categories) + 1), is_active: true, imageUrl: null, remove_image: false };
    },
    openCategory(data, trigger) {
        this.category = Object.assign(this.blankCategory(), data || {});
        $dispatch('open-dialog', { id: 'category-form-dialog', trigger });
    },
    categoryError() {
        return @js($oldForm) === (this.category.id ? 'category-edit-' + this.category.id : 'category-create');
    },
    url(template, id) {
        return template.replace('__ID__', encodeURIComponent(id));
    },
    init() {
        this.category = this.blankCategory();
        const old = @js($isCategoryForm ? old() : null);
        if (!old) return;
        this.$nextTick(() => this.openCategory({
            id: old.editing_id || null, name: old.name || '', description: old.description || '',
            color: old.color || 'purple', sort_order: old.sort_order || 0, is_active: [true, 1, '1'].includes(old.is_active),
        }, null));
    },
}">
    <x-owner.page-header lift title="Kategori" purpose="Pelanggan memakai ini untuk menyaring. Urutannya sama dengan di halaman booking.">
        @if (count($categories) > 0)
            <x-slot:action><x-ui.button id="category-create-button" variant="primary" icon="plus" x-on:click="openCategory(null, $el)">Tambah kategori</x-ui.button></x-slot:action>
        @endif
    </x-owner.page-header>
    @include('owner.services.tabs', ['active' => $activeTab])
    @include('owner.services.categories')
</div>
@endif
@endsection
