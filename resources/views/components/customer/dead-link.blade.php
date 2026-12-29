{{--
    A reservation link that no longer works (BQ-216). Everything is written into the page: the access page loads no
    resource while it holds the credential.
--}}
<div {{ $attributes->class('text-left') }}>
    <svg viewBox="0 0 220 130" class="mx-auto block h-[130px] w-[220px] text-sf-primary-text" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="110" cy="68" r="58" class="fill-sf-tint-strong" stroke="none" />
        <path d="M66 58V44a22 22 0 0 1 44 0v14" />
        <rect x="54" y="58" width="68" height="52" rx="12" class="fill-sf-surface" />
        <path d="M88 78v12" />
        <g class="text-sf-warning-dot"><circle cx="150" cy="82" r="14" class="fill-sf-warning-bg" /><path d="M161 91l24 20M176 104l7-8" /></g>
    </svg>
    <h1 class="mt-4 text-center text-[22px] font-bold leading-7 tracking-[-0.4px]">Link ini sudah tidak berlaku</h1>
    <p class="mx-auto mt-1 max-w-[320px] text-center text-[15px] leading-[22px] text-sf-muted">Mungkin sudah kedaluwarsa atau diganti dengan yang baru.</p>
    <div class="sf-rows mt-5 border-t border-sf-divider">
        @foreach ([['mail', 'Cari email paling baru', 'Setiap perubahan jadwal mengirim link baru'], ['whatsapp', 'Tidak ketemu?', 'Minta bisnis mengirim ulang link Anda']] as [$icon, $title, $detail])
            <div class="flex items-center gap-3.5 py-3.5">
                <span class="sf-row-icon"><x-customer.icon :name="$icon" /></span>
                <span class="min-w-0"><span class="block text-[15px] font-bold leading-5">{{ $title }}</span><span class="block text-[13px] leading-[18px] text-sf-muted">{{ $detail }}</span></span>
            </div>
        @endforeach
    </div>
    <a href="/" class="sf-btn-secondary sf-btn-lg mt-2 w-full">Ke halaman utama BookQu</a>
</div>
