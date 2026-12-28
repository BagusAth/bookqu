<!DOCTYPE html>
<html lang="id">
{{--
    Pengatur halaman depan (D-036, FR-PUBLIC-007, owner-portal.md §8.9): the whole screen for one task, so it has no portal
    menu. Three tabs beside the live page; on a phone the page stays on top and the tabs sit at the bottom.
    Data: App\Actions\Tenant\GetLandingEditor. Behaviour: resources/js/owner/landing-editor.js.
--}}
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF">
    <title>Atur halaman depan — BookQu</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    {{-- Every pair on offer, so the examples show the real letters. --}}
    <link href="{{ $editor['fontsUrl'] }}" rel="stylesheet">
    @vite(['resources/js/shared/ui.js', 'resources/js/owner/ui.js', 'resources/js/owner/landing-editor.js', 'resources/css/owner/app.css', 'resources/js/owner/app.js'])
</head>
@php
    $config = $editor + ['urls' => [
        'save' => route('owner.booking-page.landing'),
        'preview' => route('owner.booking-page.landing.preview'),
        'media' => route('owner.booking-page.media.store'),
    ]];
    $panelTitle = 'text-bq-section text-bq-ink';
    $choice = 'cursor-pointer rounded-bq-control border border-bq-border bg-bq-surface text-bq-small font-semibold text-bq-ink hover:bg-bq-background aria-pressed:border-transparent aria-pressed:bq-selected';
@endphp
<body class="bq-owner bg-bq-background font-owner text-bq-body text-bq-text antialiased">
{{-- `data-short`: a phone with the keyboard open or on its side. The fields need the room, so the page itself and the notice step aside. --}}
<div class="group/editor flex h-dvh flex-col overflow-hidden" x-bind:data-short="short" x-data="landingEditor({{ \Illuminate\Support\Js::from($config) }})" x-on:keydown.window="shortcut($event)">
    <header class="flex shrink-0 items-center gap-1.5 border-b border-bq-border bg-bq-surface px-2 py-2 group-data-short/editor:py-1 sm:gap-2 sm:px-4">
        <x-ui.button :href="route('owner.booking-page', ['section' => 'landing'])" variant="ghost" icon="chevron-left" icon-only aria-label="Kembali ke Halaman Booking" title="Kembali" x-on:click="finish($event)" />
        <div class="mr-auto min-w-0">
            <h1 class="truncate text-bq-form font-bold text-bq-ink sm:text-bq-section">Halaman depan</h1>
            <p class="flex items-center gap-1 text-bq-small" role="status">
                <span x-show="status === 'saved'" class="inline-flex items-center gap-1 text-bq-success"><x-owner.icon name="check" class="size-4" />Tersimpan</span>
                <span x-show="status === 'saving'" x-cloak class="text-bq-text-muted">Menyimpan…</span>
                <span x-show="status === 'failed' || status === 'outdated'" x-cloak class="font-semibold text-bq-danger">Belum tersimpan</span>
                <span class="hidden truncate text-bq-text-muted sm:inline" x-show="status === 'saved'" x-text="'· ' + (published ? (hasChanges ? 'ada perubahan yang belum terbit' : 'sudah terbit') : 'belum diterbitkan')"></span>
            </p>
        </div>
        <x-ui.button variant="ghost" icon="undo" icon-only aria-label="Urungkan" title="Urungkan" class="max-[22.5rem]:hidden" x-on:click="undo()" x-bind:disabled="!past.length" />
        <x-ui.button variant="ghost" icon="redo" icon-only aria-label="Ulangi" title="Ulangi" class="max-sm:hidden" x-on:click="redo()" x-bind:disabled="!future.length" />
        <x-ui.button :href="route('owner.booking-page.landing.preview')" target="_blank" rel="noopener" icon="external" class="max-lg:hidden" x-on:click="finish($event)">Lihat halaman</x-ui.button>
        <x-ui.button variant="primary" class="max-sm:px-3.5" x-on:click="send('publish')" x-bind:disabled="saving || (published && !hasChanges && status === 'saved')">
            <span x-text="published && !hasChanges && status === 'saved' ? 'Terbit' : 'Terbitkan'">Terbitkan</span>
        </x-ui.button>
        <x-ui.menu id="landing-menu" label="Pilihan lain" framed>
            <a role="menuitem" tabindex="-1" class="lg:hidden" href="{{ route('owner.booking-page.landing.preview') }}" target="_blank" rel="noopener" x-on:click="finish($event)">Lihat halaman</a>
            <a role="menuitem" tabindex="-1" class="hidden group-data-short/editor:flex" href="{{ route('owner.booking-page', ['section' => 'domain']) }}" x-on:click="finish($event)">Atur domain</a>
            <button type="button" role="menuitem" tabindex="-1" class="min-[22.5rem]:hidden" x-show="past.length" x-on:click="undo()">Urungkan perubahan</button>
            <button type="button" role="menuitem" tabindex="-1" class="sm:hidden" x-show="future.length" x-on:click="redo()">Ulangi perubahan</button>
            <button type="button" role="menuitem" tabindex="-1" x-show="published && hasChanges" x-on:click="ask('discard', 'Buang perubahan?', 'Halaman kembali seperti yang sekarang dilihat pelanggan.', 'Buang perubahan', $el)">Buang perubahan</button>
            <button type="button" role="menuitem" tabindex="-1" x-show="published" x-on:click="ask('unpublish', 'Sembunyikan halaman depan?', 'Domain Anda akan langsung membuka halaman booking. Desainnya tetap tersimpan.', 'Sembunyikan', $el, 'primary')">Sembunyikan halaman</button>
            <button type="button" role="menuitem" tabindex="-1" x-on:click="ask('reset', 'Mulai dari awal?', 'Warna, susunan, dan tulisan yang Anda ubah di sini akan hilang. Layanan dan galeri tetap aman.', 'Mulai dari awal', $el)">Mulai dari awal</button>
        </x-ui.menu>
    </header>

    <div x-show="status === 'failed'" x-cloak role="alert" class="flex shrink-0 flex-wrap items-center gap-x-3 gap-y-2 bg-bq-danger-bg px-4 py-2 text-bq-danger group-data-short/editor:flex-nowrap group-data-short/editor:py-1">
        <p class="min-w-0 flex-1 basis-60" x-text="problem">Perubahan terakhir belum tersimpan. Isian Anda tetap ada di sini.</p><x-ui.button size="sm" x-ref="retry" x-on:click="send(failedAction)">Coba lagi</x-ui.button>
    </div>
    <div x-show="status === 'outdated'" x-cloak role="alert" class="flex shrink-0 flex-wrap items-center gap-x-3 gap-y-2 bg-bq-warning-bg px-4 py-2 text-bq-warning-copy">
        <p class="flex-1 basis-60">Halaman ini sudah diubah di tempat lain. Muat ulang untuk melanjutkan dari versi terbaru.</p><x-ui.button size="sm" x-on:click="reload()">Muat ulang</x-ui.button>
    </div>
    @unless ($editor['domain']['connected'])
        <p class="shrink-0 border-b border-bq-border bg-bq-primary-light px-4 py-2 text-bq-small text-bq-ink group-data-short/editor:hidden">Halaman depan tampil di domain Anda sendiri. <a class="bq-link" href="{{ route('owner.booking-page', ['section' => 'domain']) }}" x-on:click="finish($event)">{{ $editor['domain']['name'] !== '' ? 'Lihat status domain' : 'Hubungkan domain' }}</a></p>
    @endunless

    <div class="flex min-h-0 flex-1 flex-col-reverse min-[56rem]:flex-row">
        <aside class="flex min-h-0 flex-1 flex-col-reverse border-bq-border bg-bq-surface max-[56rem]:border-t min-[56rem]:w-108 min-[56rem]:flex-none min-[56rem]:flex-col min-[56rem]:border-r" aria-label="Pengaturan">
            <div role="tablist" aria-label="Pengaturan halaman depan" class="flex shrink-0 gap-1.5 border-bq-border px-2 py-2 group-data-short/editor:py-1 max-[56rem]:border-t sm:px-4 min-[56rem]:border-b min-[56rem]:py-3">
                @foreach (['template' => ['Template', 'layout'], 'look' => ['Warna & gaya', 'palette'], 'sections' => ['Bagian & isi', 'services']] as $key => [$tabLabel, $tabIcon])
                    <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" x-bind:aria-selected="(tab === @js($key)).toString()" x-on:click="openTab(@js($key))"
                        class="grid min-h-12 flex-1 group-data-short/editor:min-h-11 cursor-pointer content-center justify-items-center gap-0.5 rounded-bq-control px-1 text-bq-small font-bold text-bq-text-muted hover:bg-bq-background aria-selected:bq-selected min-[56rem]:min-h-11 min-[56rem]:text-bq-body">
                        <x-owner.icon :name="$tabIcon" class="size-5 group-data-short/editor:hidden min-[56rem]:hidden" />{{ $tabLabel }}
                    </button>
                @endforeach
            </div>

            <div x-ref="panel" class="relative min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 pt-4 pb-8 group-data-short/editor:pt-2 min-[56rem]:px-5 min-[56rem]:pt-5">
                @include('owner.landing-editor.template')
                @include('owner.landing-editor.look')
                @include('owner.landing-editor.sections')
            </div>
        </aside>

        <section class="flex min-w-0 flex-col p-2.5 group-data-short/editor:max-[56rem]:hidden max-[56rem]:h-[42%] max-[56rem]:shrink-0 min-[56rem]:flex-1 min-[56rem]:p-5" aria-label="Pratinjau">
            <div class="flex items-center justify-between gap-3 pb-3 max-[56rem]:hidden">
                <p class="text-bq-text-muted">Klik tulisan atau gambar untuk mengubahnya</p>
                <div class="flex gap-1.5" role="group" aria-label="Ukuran layar">
                    @foreach (['phone' => ['HP', 'phone'], 'desktop' => ['Komputer', 'monitor']] as $key => [$deviceLabel, $deviceIcon])
                        <button type="button" class="bq-chip" x-bind:class="{ 'bq-chip-on': device === @js($key) }" x-bind:aria-pressed="(device === @js($key)).toString()" x-on:click="device = @js($key)"><x-owner.icon :name="$deviceIcon" class="size-4.5" />{{ $deviceLabel }}</button>
                    @endforeach
                </div>
            </div>
            <div x-ref="canvas" class="relative min-h-0 flex-1 overflow-hidden rounded-bq-panel bg-bq-surface-2 shadow-bq-card">
                <iframe x-ref="frame" title="Pratinjau halaman depan" tabindex="-1" class="absolute top-0 left-0 origin-top-left border-0 bg-bq-surface" x-bind:srcdoc="initialHtml" x-on:load="ready(); fit()"></iframe>
            </div>
        </section>
    </div>
</div>

@include('components.owner.toast')
@include('components.owner.confirm-modal')
@include('components.owner.session-expired')
</body>
</html>
