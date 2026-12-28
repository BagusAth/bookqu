{{--
    The email a forgotten password leads to, drawn as a letter coming out of its envelope. It has no button or field on
    purpose: beside a real form, a drawn one would be pressed.
--}}
<svg viewBox="0 0 480 372" class="mx-auto block w-full max-w-[440px] drop-shadow-2xl wide:max-w-[560px]">
    <path d="M40 164 222 34a31 31 0 0 1 36 0l182 130z" class="fill-bq-selected-border" />
    <rect x="30" y="156" width="420" height="206" rx="26" class="fill-bq-selected-border" />
    <rect x="76" y="52" width="328" height="270" rx="20" class="fill-bq-surface" />
    <image href="{{ asset('images/logo-icon.png') }}" x="102" y="76" width="36" height="36" />
    <text x="148" y="101" class="fill-bq-ink text-[18px] font-bold">BookQu</text>
    <text x="102" y="153" class="fill-bq-ink text-[25px] font-bold tracking-[-.02em]">Kata sandi baru</text>
    <text x="102" y="180" class="fill-bq-text-muted text-[16px]">Link berlaku {{ config('auth.passwords.users.expire') }} menit</text>
    <g fill="none" stroke-width="11" stroke-linecap="round" class="stroke-bq-data"><circle cx="338" cy="104" r="17" /><path d="M338 121v52M338 152h15M338 171h20" /></g>
    <path d="M30 176v160a26 26 0 0 0 26 26h368a26 26 0 0 0 26-26V176L262 292a38 38 0 0 1-44 0z" class="fill-bq-primary-light" />
    <path d="m38 354 146-86M442 354l-146-86" fill="none" stroke-width="3" stroke-linecap="round" class="stroke-bq-primary-border" />
</svg>
