{{--
    Shown on Paket & Tagihan after the owner opened a page their plan does not have: what that page does for them
    and the plan that opens it. `feature` and `message` come from CheckSubscription, which already refused.
--}}
@php
    [$title, $scene, $points] = match ($feature) {
        'customers' => ['Kenali pelanggan yang datang lagi', 'salon', ['Riwayat dan total belanja tiap orang', 'Catatan khusus, misalnya permintaan kursi', 'Siapa yang sudah lama tidak datang']],
        'units' => ['Cegah satu ruangan dipesan dua kali', 'ruang', ['Satu ruangan atau alat untuk beberapa layanan', 'Jamnya tertutup sendiri begitu terpakai', 'Lihat unit yang paling sibuk']],
        'promos' => ['Isi jam sepi dengan promo', 'wisuda', ['Kode potongan yang mudah dibagikan', 'Bisa dibatasi hari dan jam tertentu', 'Berhenti sendiri saat kuota habis']],
        'reviews' => ['Tampilkan kata pelanggan Anda', 'podcast', ['Ulasan hanya dari yang sudah datang', 'Balas langsung dari BookQu', 'Rata-rata bintang di halaman booking']],
        'add-ons' => ['Tawarkan tambahan saat memesan', 'foto', ['Barang atau jasa kecil dengan harga sendiri', 'Dipilih pelanggan sebelum membayar', 'Tercatat di booking yang sama']],
        default => ['Fitur ini ada di paket yang lebih tinggi', 'rapat', []],
    };
@endphp

<section data-locked-feature="{{ $feature }}" aria-labelledby="locked-title" class="bq-ringed grid items-center gap-5 rounded-bq-panel bg-bq-primary-light p-5 sm:p-6 @2xl/page:grid-cols-[minmax(0,12rem)_minmax(0,1fr)] @2xl/page:gap-8">
    <img src="{{ asset('images/layanan/'.$scene.'.svg') }}" alt="" class="aspect-6/5 w-full max-w-48 rounded-bq-panel object-cover max-sm:hidden">
    <div class="grid justify-items-start gap-2">
        <h2 id="locked-title" class="font-bq-heading text-xl font-bold text-balance text-bq-ink">{{ $title }}</h2>
        <p class="text-bq-form text-bq-text-muted">{{ $message }}</p>
        @if ($points !== [])
            <ul class="mt-1 grid gap-2">@foreach ($points as $point)<li class="flex items-center gap-2.5"><x-owner.icon name="check" class="size-4.5 shrink-0 text-bq-success" />{{ $point }}</li>@endforeach</ul>
        @endif
        @if ($points !== [] && $upgrade && $upgrade['planId'])
            <x-ui.button variant="primary" class="mt-2" :href="route('owner.checkout', $upgrade['planId'])">Naik ke {{ $upgrade['label'] }}, {{ \App\Support\Rupiah::format($upgrade['price']) }}</x-ui.button>
        @endif
    </div>
</section>
