<section aria-labelledby="cta-title" class="mx-auto max-w-[1296px] px-4 pb-20 pt-14 md:px-8 md:pb-28 md:pt-20 xl:px-12">
    <div class="relative grid items-center gap-8 overflow-hidden rounded-[28px] bg-bq-primary-light p-7 md:p-12 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] lg:p-14">
        <x-public.landing.orbit class="-bottom-64 -right-40 size-[560px]" />
        <div class="relative">
            <h2 id="cta-title" class="text-[28px] font-bold leading-tight tracking-[-.02em] md:text-[40px]">Siap menerima booking pertama?</h2>
            <p class="mt-3 max-w-[520px] text-base">Isi layanan dan jam buka, lalu bagikan satu link ke pelanggan Anda. Paket Basic gratis tanpa batas waktu.</p>
            <x-public.landing.account-action class="bq-btn-primary mt-7 min-h-14 px-7 text-base" />
        </div>
        <div class="relative hidden justify-end gap-4 lg:flex" aria-hidden="true">
            @foreach (['salon' => '-rotate-6', 'lapangan' => 'mt-10', 'kelas' => 'rotate-6'] as $picture => $place)
                <img src="{{ asset('images/layanan/'.$picture.'.svg') }}" alt="" loading="lazy" class="size-28 rounded-[24px] border-4 border-bq-surface object-cover xl:size-36 {{ $place }}">
            @endforeach
        </div>
    </div>
</section>
