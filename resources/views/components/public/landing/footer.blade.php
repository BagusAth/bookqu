<footer id="about" class="scroll-mt-20 border-t border-bq-border bg-bq-surface">
    <div class="mx-auto grid max-w-[1296px] grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-x-4 gap-y-6 px-4 py-10 md:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)] md:px-8 md:py-12 xl:px-12">
        <div class="max-md:col-span-2">
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center gap-2.5 text-lg font-bold"><img src="{{ asset('images/logo-icon.png') }}" alt="" class="size-8 object-contain">BookQu</a>
            <p class="mt-2 max-w-xs text-bq-body text-bq-text-muted">Aplikasi booking online untuk usaha jasa</p>
        </div>
        <nav aria-label="Link kaki halaman">
            <h2 class="text-bq-body font-bold">Jelajahi</h2>
            <ul class="mt-1 text-bq-body text-bq-text-muted">
                <li><a href="{{ route('demo') }}" class="inline-flex min-h-11 items-center hover:text-bq-ink hover:underline md:min-h-9">Demo</a></li>
                <li><a href="{{ url('/#features') }}" class="inline-flex min-h-11 items-center hover:text-bq-ink hover:underline md:min-h-9">Fitur</a></li>
                <li><a href="{{ url('/#pricing') }}" class="inline-flex min-h-11 items-center hover:text-bq-ink hover:underline md:min-h-9">Harga</a></li>
                <li><a href="{{ route('privacy-policy') }}" class="inline-flex min-h-11 items-center hover:text-bq-ink hover:underline md:min-h-9">Kebijakan Privasi</a></li>
                <li><a href="{{ route('terms-conditions') }}" class="inline-flex min-h-11 items-center hover:text-bq-ink hover:underline md:min-h-9">Syarat &amp; Ketentuan</a></li>
            </ul>
        </nav>
        <div>
            <h2 class="text-bq-body font-bold">Kontak</h2>
            <ul class="mt-1 text-bq-body text-bq-text-muted">
                <li><a href="mailto:bookquind@gmail.com" class="inline-flex min-h-11 items-center hover:text-bq-ink hover:underline md:min-h-9">bookquind@gmail.com</a></li>
                <li><a href="https://wa.me/62895416023108" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center hover:text-bq-ink hover:underline md:min-h-9"><span>WhatsApp <span class="whitespace-nowrap">+62 895-4160-23108</span></span></a></li>
                <li class="flex min-h-9 items-center">Tembalang, Semarang</li>
            </ul>
        </div>
    </div>
    <p class="border-t border-bq-border px-4 py-5 text-center text-bq-small text-bq-text-muted">&copy; {{ date('Y') }} BookQu</p>
</footer>
