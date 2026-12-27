{{--
    The address signed up before. Only the typed address is shown, never the old sign-up: nobody has proved it is theirs.
    "Pakai email lain" brings back the form with everything the visitor typed.
--}}
@props(['closesAtLabel', 'trialDays'])

<div x-data="{ again: false }">
    <div x-show="! again" role="status">
        <x-public.early-access.next-step />
        <p class="mt-5 truncate rounded-bq-panel bg-bq-primary-light px-4.5 py-4 text-bq-section font-bold" title="{{ old('email') }}">{{ old('email') }}</p>
        <h2 class="mt-6 text-[27px] leading-[1.1] font-bold tracking-[-.03em] text-balance md:text-[32px]">Email ini sudah terdaftar</h2>
        <p class="mt-2 text-base text-bq-text-muted">Buat akun dengan email ini untuk mengaktifkan Premium.</p>
        <a href="{{ route('register') }}" class="bq-btn bq-btn-primary mt-5 min-h-14 w-full text-base">Buat akun</a>
        <div class="mt-2 flex flex-wrap justify-between gap-x-6 text-bq-form font-semibold text-bq-primary">
            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center underline-offset-4 hover:underline">Sudah punya akun? Masuk</a>
            <a href="{{ route('early-access', ['baru' => 1]) }}#daftar" x-on:click.prevent="again = true; $nextTick(() => $root.querySelector('[name=email]').select())" class="inline-flex min-h-11 items-center underline-offset-4 hover:underline">Pakai email lain</a>
        </div>
    </div>
    <div x-show="again" x-cloak><x-public.early-access.form :closes-at-label="$closesAtLabel" :trial-days="$trialDays" known-email /></div>
</div>
