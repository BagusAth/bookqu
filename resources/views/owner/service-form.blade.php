@extends('owner.layouts.app')

@section('title', $service ? 'Ubah layanan' : 'Tambah layanan')

{{--
    Add or change one service on a page of its own: three numbered steps, and beside them the card customers see,
    which changes while typing. Data comes from App\Actions\Service\GetServiceForm.
--}}

@php
    $formKey = $service ? 'service-edit-'.$service->id : 'service-create';
    $isOld = $errors->any() && old('_form') === $formKey;
    $value = fn (string $key) => $isOld ? old($key, is_array($values[$key]) ? [] : '') : $values[$key];
    $ids = fn (string $key): array => array_map(strval(...), array_filter((array) $value($key), is_scalar(...)));
    $duration = $value('durasi');
    $durationPresets = [30, 60, 90, 120];
    $preview = [
        'name' => (string) $value('namalayanan'),
        'price' => (string) $value('harga'),
        'unit' => (string) $value('satuan_harga'),
        'capacity' => (string) $value('kapasitas'),
        'mode' => (string) $value('booking_mode'),
        'maxPeople' => (string) $value('max_people'),
        'hasStaff' => $values['hasStaff'],
        'duration' => (string) $duration,
        'durationUnit' => (string) $value('satuan_durasi'),
        'custom' => ! in_array((int) $duration, $durationPresets, true),
        'image' => (string) $value('image_asset_id'),
        'removed' => (bool) ($isOld && old('remove_image')),
        'popular' => (bool) $value('is_popular'),
        'active' => (bool) $value('is_active'),
        'images' => array_column($pickerImages, 'url', 'id'),
        'saved' => $values['imageUrl'],
        'scenes' => \App\Support\ServiceArtwork::SCENES,
        'scenePath' => asset('images/layanan').'/',
    ];
    $locked = $service === null && ! $usage['allowed'];
@endphp

@section('content')
<div class="mx-auto grid max-w-5xl grid-cols-[minmax(0,1fr)] gap-5">
    <x-owner.page-header lift :title="$service ? 'Ubah layanan' : 'Tambah layanan'" :back="route('owner.services')" back-label="Layanan"
        :purpose="$service ? 'Perubahan harga dan durasi hanya berlaku untuk booking baru.' : 'Pratinjau berubah selagi Anda mengisi.'">
        @unless ($locked)
            {{-- Where the card does not fit beside the form it stands under it, far below the first field. --}}
            <x-slot:action><x-ui.button href="#pratinjau-layanan" class="@4xl/page:hidden">Lihat pratinjau</x-ui.button></x-slot:action>
        @endunless
    </x-owner.page-header>

    @if ($locked)
        <x-owner.upgrade-prompt feature="Layanan tambahan" plan="Basic+" :description="$usage['message']" />
    @else
    <form method="POST" enctype="multipart/form-data" data-guard="{{ $errors->any() ? 'edited' : '' }}" x-data="ownerServiceForm(@js($preview))"
        class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,1fr)_20rem]"
        {{-- The background of the built-in picture follows the name, as in App\Support\ServiceArtwork::variantFor. --}}
        x-effect="scenePath = @js($preview['scenePath']) + ['', '2/', '3/'][[...name.trim().toLowerCase()].reduce((sum, letter) => sum + letter.codePointAt(0), 0) % 3]"
        action="{{ $service ? route('owner.services.update', $service->id) : route('owner.services.store') }}">
        @csrf
        @if ($service) @method('PUT') @endif
        <input type="hidden" name="_form" value="{{ $formKey }}">

        <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
            @include('owner.services.form.identity')
            @include('owner.services.form.price')
            @if ($unitOptions !== null || $addOnOptions !== null)
                @include('owner.services.form.extras')
            @endif
        </div>

        <div class="grid grid-cols-[minmax(0,1fr)] gap-4 @4xl/page:sticky @4xl/page:top-22 @4xl/page:col-start-2 @4xl/page:row-span-2 @4xl/page:row-start-1">
            @include('owner.services.form.preview')
        </div>

        <footer class="bq-panel flex flex-wrap items-center justify-end gap-x-4 gap-y-2 px-4 py-3 sm:px-5">
            @if ($service)<p class="mr-auto text-bq-text-muted max-md:hidden">Harga baru tidak mengubah booking lama.</p>@endif
            <x-ui.button :href="route('owner.services')" class="max-sm:flex-1">Batal</x-ui.button>
            <x-ui.button type="submit" variant="primary" class="max-sm:flex-2">{{ $service ? 'Simpan perubahan' : 'Tambah layanan' }}</x-ui.button>
        </footer>
    </form>
    @endif
</div>
@endsection
