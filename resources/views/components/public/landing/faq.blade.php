{{-- Questions before signing up. Every answer follows product.md §5-§7; the figures of Basic come from the plan cards. --}}
@php
    $basic = collect($planCards)->firstWhere('key', 'basic');
    $fee = \App\Support\Rupiah::format($basic['platform_fee']);
    $faqs = [
        ['Apakah paket Basic benar-benar gratis?', "Ya, tanpa biaya langganan dan tanpa batas waktu. Basic mencakup {$basic['bookings']} booking online per bulan dan {$basic['services']} layanan. Untuk setiap pembayaran online ada biaya platform {$fee}, dipotong dari uang yang Anda terima. Pelanggan tetap membayar sesuai harga layanan."],
        ['Apakah pelanggan harus mengunduh aplikasi atau membuat akun?', 'Tidak. Pelanggan membuka link Anda di browser, memilih layanan dan jam, mengisi nama dan kontak, lalu membayar.'],
        ['Bagaimana uang pembayaran sampai ke saya?', 'Pembayaran online masuk ke saldo BookQu Anda setelah dipotong biaya penyedia pembayaran 0,7%. Anda mengajukan pencairan ke rekening bank, lalu tim BookQu memeriksa dan mentransfernya.'],
        ['Bagaimana kalau pelanggan datang langsung atau membayar tunai?', 'Catat bookingnya dari portal Anda. Jam itu ikut tertutup di halaman booking, dan booking yang Anda catat sendiri tidak mengurangi jatah booking online.'],
        ['Bisakah dua orang memesan jam yang sama?', 'Tidak, kecuali Anda memang mengizinkannya. Untuk kelas atau sewa ruang, isi kapasitas layanan, dan jam itu tertutup saat tempatnya habis.'],
        ['Bisakah pelanggan memindahkan jadwal atau meminta uang kembali?', 'Jadwal bisa dipindahkan lewat link di email pelanggan sebelum batas waktu yang Anda tentukan. Permintaan uang kembali hanya tersedia bila Anda mengaktifkannya, dan Anda yang memutuskan.'],
        ['Apa yang terjadi kalau paket berbayar saya berakhir?', 'Bisnis Anda lanjut di paket Basic dan tidak ada data yang dihapus. Fitur di luar Basic terkunci, lalu kembali seperti semula saat Anda berlangganan lagi.'],
    ];
@endphp

<section id="tanya-jawab" aria-labelledby="faq-title" class="relative mx-auto max-w-[1296px] scroll-mt-20 px-4 pt-20 md:px-8 md:pt-28 xl:px-12">
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.9fr)] lg:gap-14">
        <div class="lg:sticky lg:top-28 lg:self-start">
            <h2 id="faq-title" class="text-[28px] font-bold leading-tight tracking-[-.02em] text-balance md:text-[40px]">Yang sering ditanyakan</h2>
            <p class="mt-3 text-base text-bq-text-muted">Belum menemukan jawabannya? <a href="#about" class="font-bold text-bq-primary underline underline-offset-4">Hubungi kami</a></p>
            <img src="{{ asset('images/layanan/pelanggan.svg') }}" alt="" loading="lazy" class="mt-8 hidden aspect-[4/3] w-full max-w-[340px] rounded-[24px] object-cover lg:block">
        </div>
        <div class="grid divide-y divide-bq-border overflow-hidden rounded-[22px] bg-bq-surface shadow-bq-card">
            @foreach ($faqs as [$question, $answer])
                <details class="group" @if ($loop->first) open @endif>
                    <summary class="flex min-h-16 cursor-pointer list-none items-center gap-4 px-5 py-4 text-base font-bold hover:bg-bq-primary-light focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-bq-primary md:px-7 [&::-webkit-details-marker]:hidden">
                        <span class="min-w-0 grow">{{ $question }}</span>
                        <x-owner.icon name="chevron-down" class="size-5 shrink-0 text-bq-primary group-open:rotate-180 motion-safe:transition-transform" />
                    </summary>
                    <p class="max-w-[68ch] px-5 pb-5 text-bq-form text-bq-text-muted md:px-7 md:pb-6">{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
