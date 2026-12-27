{{-- Short footer of the early access page (BQ-175). --}}
<footer class="border-t border-bq-border bg-bq-surface">
    <div class="mx-auto flex max-w-[1296px] flex-wrap items-center justify-between gap-x-8 gap-y-2 px-4 py-7 text-bq-body md:px-8 xl:px-12">
        <p class="font-bold">BookQu, Semarang</p>
        <nav aria-label="Link kaki halaman" class="flex flex-wrap gap-x-6">
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center hover:underline">Halaman utama</a>
            <a href="{{ route('privacy-policy') }}" class="inline-flex min-h-11 items-center hover:underline">Kebijakan Privasi</a>
            <a href="{{ route('terms-conditions') }}" class="inline-flex min-h-11 items-center hover:underline">Syarat &amp; Ketentuan</a>
        </nav>
    </div>
</footer>
