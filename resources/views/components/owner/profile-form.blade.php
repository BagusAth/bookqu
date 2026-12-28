{{-- The four business details an account needs, opened in its place on Beranda by open-complete-profile. --}}
@php
    $tenant = auth()->user()?->tenant;
    $fields = [
        'namabisnis' => ['Nama bisnis', $tenant?->namabisnis, 'Contoh: Yoga Studio', 'Alamat halaman booking dibuat dari nama ini.'],
        'jenisbisnis' => ['Jenis bisnis', $tenant?->jenisbisnis, 'Contoh: studio foto', null],
        'nomorhp' => ['Nomor HP', $tenant?->nomorhp ?? auth()->user()?->nomorhp, '08xxxxxxxxxx', null],
    ];
    $hasErrors = $errors->any() && old('_form') === 'complete-profile';
@endphp

<x-owner.inline-form id="complete-profile" icon="user" title="Lengkapi profil bisnis" description="Empat isian, lalu akun siap dipakai." reopen-for="complete-profile" x-on:open-complete-profile.window="show($event.detail?.trigger)">
    <form method="POST" action="{{ route('owner.profile.complete') }}" id="form-complete-profile" x-data="{ sending: false }" x-on:submit="sending = true" class="grid max-w-2xl gap-4 sm:grid-cols-2">
        @csrf
        <input type="hidden" name="_form" value="complete-profile">
        @foreach ($fields as $name => [$label, $value, $placeholder, $help])
            <div @class(['grid content-start gap-1.5', 'sm:col-span-2' => $name === 'namabisnis'])>
                <label for="input-complete-{{ $name }}" class="bq-label">{{ $label }}</label>
                <input type="{{ $name === 'nomorhp' ? 'tel' : 'text' }}" name="{{ $name }}" id="input-complete-{{ $name }}" value="{{ $hasErrors ? old($name) : $value }}" required placeholder="{{ $placeholder }}" class="bq-input w-full" @if ($hasErrors && $errors->has($name)) aria-invalid="true" aria-describedby="complete-{{ $name }}-error" @endif>
                @if ($hasErrors && $errors->has($name))
                    <p id="complete-{{ $name }}-error" class="text-bq-small font-medium text-bq-danger">{{ $errors->first($name) }}</p>
                @elseif ($help)
                    <p class="text-bq-small text-bq-text-muted">{{ $help }}</p>
                @endif
            </div>
        @endforeach
        <div class="grid gap-1.5 sm:col-span-2">
            <label for="input-complete-alamat" class="bq-label">Alamat</label>
            <textarea name="alamat" id="input-complete-alamat" rows="2" required placeholder="Alamat bisnis" class="bq-input w-full" @if ($hasErrors && $errors->has('alamat')) aria-invalid="true" aria-describedby="complete-alamat-error" @endif>{{ $hasErrors ? old('alamat') : $tenant?->alamat }}</textarea>
            @if ($hasErrors && $errors->has('alamat'))<p id="complete-alamat-error" class="text-bq-small font-medium text-bq-danger">{{ $errors->first('alamat') }}</p>@endif
        </div>
        <div class="flex flex-wrap justify-end gap-2 sm:col-span-2">
            <x-ui.button x-on:click="hide()">Nanti saja</x-ui.button>
            <x-ui.button type="submit" variant="primary" x-bind:disabled="sending" id="btn-submit-complete-profile"><span x-text="sending ? 'Menyimpan…' : 'Simpan profil'">Simpan profil</span></x-ui.button>
        </div>
    </form>
</x-owner.inline-form>
