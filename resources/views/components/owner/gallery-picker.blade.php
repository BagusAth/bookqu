{{--
    Gallery image picker frame (BQ-129, owner-portal.md §9): one gallery per business. The page
    passes `images` (['id' => …, 'url' => …, 'alt' => …]) from that gallery; the chosen id goes into
    the hidden input `name`. Uploading lives on the gallery page (`gallery-url`). Pass `model` (an
    Alpine expression, BQ-142) to bind the choice to page state, for example in an edit dialog.
--}}
@props([
    'name',
    'images' => [],
    'selected' => null,
    'galleryUrl' => null,
    'label' => 'Pilih gambar',
    'model' => null,
])

@php $pickerId = 'gallery-'.\Illuminate\Support\Str::slug($name); @endphp

<div x-data="{ chosen: @js($selected !== null ? (string) $selected : '') }" @if ($model) x-modelable="chosen" x-model="{{ $model }}" @endif {{ $attributes->merge(['class' => 'space-y-2']) }}>
    <input type="hidden" name="{{ $name }}" x-bind:value="chosen">

    @if (count($images) === 0)
        <p class="text-bq-text-muted">Galeri masih kosong. Unggah gambar ke galeri bisnis, lalu pilih di sini. @if ($galleryUrl)<a href="{{ $galleryUrl }}" id="{{ $pickerId }}-gallery" class="bq-link">Buka galeri</a>@endif</p>
    @else
        <div role="radiogroup" aria-label="{{ $label }}" class="-m-1 flex max-h-56 flex-wrap gap-2.5 overflow-y-auto p-1">
            <button type="button" role="radio" class="bq-thumb bq-thumb-none" x-bind:aria-checked="chosen === '' ? 'true' : 'false'" x-on:click="chosen = ''">Tanpa gambar</button>
            @foreach ($images as $image)
                <button
                    type="button"
                    role="radio"
                    class="bq-thumb"
                    aria-label="{{ filled($image['alt'] ?? null) ? $image['alt'] : 'Gambar '.$loop->iteration }}"
                    x-bind:aria-checked="chosen === @js((string) $image['id']) ? 'true' : 'false'"
                    x-on:click="chosen = @js((string) $image['id'])"
                ><img src="{{ $image['url'] }}" alt="" loading="lazy"></button>
            @endforeach
        </div>
        @if ($galleryUrl)<a href="{{ $galleryUrl }}" id="{{ $pickerId }}-gallery" class="bq-link inline-flex min-h-8 items-center">Unggah gambar ke galeri</a>@endif
    @endif
</div>
