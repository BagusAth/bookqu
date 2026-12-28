{{-- The sign-up form (FR-PUBLIC-009). Every field is required; the server normalises and judges the values. --}}
@props(['closesAtLabel', 'trialDays', 'knownEmail' => false])

@php
    $fields = ['business_name', 'business_type', 'full_name', 'whatsapp_number', 'email'];
    $messages = array_filter(array_map(fn (string $field): ?string => $errors->first($field), array_combine($fields, $fields)));
    // Separators as people write them. The server drops them and turns +62 and 62 into 0.
    $gap = '[\s\-\(\)\.]*';
@endphp

<form method="POST" action="{{ route('early-access.store') }}" x-data="earlyAccessForm(@js((object) $messages))" x-on:input="delete errors[$event.target.name]" x-on:submit="submit" x-on:pageshow.window="sending = false" class="relative grid gap-3">
    @csrf
    <div>
        <h2 class="text-xl font-bold tracking-[-.02em] md:text-2xl">Daftar Premium gratis</h2>
        <p class="mt-0.5 text-bq-body text-bq-text-muted">Sampai {{ $closesAtLabel }}, tanpa kartu kredit</p>
    </div>
    @if ($errors->any() && ! $knownEmail)
        <p role="alert" class="rounded-bq-control bg-bq-danger-bg px-4 py-3 text-bq-body font-semibold text-bq-danger">{{ $errors->first(\App\Http\Requests\EarlyAccess\StoreEarlyAccessSignupRequest::HONEYPOT) ?: 'Ada data yang perlu diperbaiki.' }}</p>
    @endif

    <x-public.early-access.form-field name="business_name" label="Nama usaha" missing="Tulis nama usaha Anda." placeholder="Contoh: Lapangan Juara" autocomplete="organization" autocapitalize="words" minlength="2" maxlength="150">
        <p class="truncate text-bq-body text-bq-text-muted">Contoh link: bookqu.my.id/<b class="text-bq-primary" x-text="$store.business.slug">lapangan-juara</b></p>
    </x-public.early-access.form-field>
    <x-public.early-access.kind-field />
    <div class="grid gap-3 sm:grid-cols-2">
        <x-public.early-access.form-field name="full_name" label="Nama Anda" missing="Tulis nama Anda, minimal 3 huruf." placeholder="Contoh: Bowo" autocomplete="name" autocapitalize="words" minlength="3" maxlength="100" />
        <x-public.early-access.form-field name="whatsapp_number" type="tel" label="Nomor WhatsApp" missing="Periksa nomornya, contoh 0812 3456 7890." placeholder="0812 3456 7890" autocomplete="tel" inputmode="tel" maxlength="24" :pattern="$gap.'(\+?'.$gap.'62|0)?'.$gap.'8'.$gap.'[1-9]('.$gap.'\d){7,10}'.$gap" title="Nomor HP Indonesia, contoh 0812 3456 7890" />
    </div>
    <x-public.early-access.form-field name="email" type="email" label="Email" missing="Periksa email Anda, contoh nama@email.com." placeholder="nama@email.com" autocomplete="email" inputmode="email" autocapitalize="none" maxlength="150" />

    {{-- Honeypot: hidden from people and assistive technology, filled only by bots --}}
    <div class="absolute -left-[9999px]" aria-hidden="true">
        <label for="early-access-website">Website</label>
        <input id="early-access-website" type="text" name="{{ \App\Http\Requests\EarlyAccess\StoreEarlyAccessSignupRequest::HONEYPOT }}" tabindex="-1" autocomplete="off">
    </div>

    <button type="submit" x-bind:aria-disabled="sending.toString()" class="bq-btn bq-btn-primary mt-1 min-h-14 w-full cursor-pointer text-base aria-disabled:opacity-70" x-text="sending ? 'Mengirim' : @js('Coba gratis '.$trialDays.' hari')">Coba gratis {{ $trialDays }} hari</button>
    <p class="text-bq-body text-bq-text-muted">Kami hanya menghubungi Anda soal early access ini. <a href="{{ route('privacy-policy') }}" class="font-semibold text-bq-primary underline underline-offset-2">Kebijakan Privasi</a></p>
</form>
