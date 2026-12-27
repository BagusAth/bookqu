{{-- Questions before signing up, and the people to ask: a question opens WhatsApp with its text. Names and photos come from config/support.php and stay away while that list is empty. Every answer follows product.md §5-§7; the figures of Basic come from the plan cards. --}}
@php
    $basic = collect($planCards)->firstWhere('key', 'basic');
    $fee = \App\Support\Rupiah::format($basic['platform_fee']);
    $payoutTime = config('support.payout_time');
    $team = config('support.team');
    $openers = ['Apakah BookQu cocok untuk usaha saya?', 'Berapa lama uang booking cair ke rekening?', 'Apa bedanya Basic+ dan Premium?'];
    $providerFee = str_replace('.', ',', (string) config('payment.provider_fee_percent')).'%';
    $faqs = array_values(array_filter([
        ['Apakah paket Basic benar-benar gratis?', "Ya, tanpa biaya langganan dan tanpa batas waktu. Anda mendapat {$basic['bookings']} booking online per bulan dan {$basic['services']} layanan. Tiap pembayaran online dipotong biaya platform {$fee} dan biaya pembayaran {$providerFee}. Halaman booking memuat tulisan \"Dibuat dengan BookQu\"."],
        ['Apakah pelanggan harus mengunduh aplikasi atau membuat akun?', 'Tidak. Pelanggan membuka link Anda di browser, memilih layanan dan jam, mengisi nama dan kontak, lalu membayar.'],
        ['Bagaimana uang pembayaran sampai ke saya?', "Pembayaran online masuk ke saldo BookQu Anda setelah dipotong biaya pembayaran {$providerFee}. Di paket Basic ada juga biaya platform {$fee}. ".'Anda mengajukan pencairan ke rekening bank, lalu tim BookQu memeriksa dan mentransfernya.'],
        $payoutTime ? ['Kapan uang saya cair?', 'Dalam '.$payoutTime.' setelah Anda mengajukan pencairan, dengan jumlah minimal '.\App\Support\Rupiah::format(config('payouts.min_amount', 10000)).'.'] : null,
        ['Bagaimana kalau pelanggan datang langsung atau membayar tunai?', 'Catat bookingnya dari portal Anda. Jam itu ikut tertutup di halaman booking, dan booking yang Anda catat sendiri tidak mengurangi jatah booking online.'],
        ['Bisakah dua orang memesan jam yang sama?', 'Tidak, kecuali Anda memang mengizinkannya. Untuk kelas atau sewa ruang, isi kapasitas layanan, dan jam itu tertutup saat tempatnya habis.'],
        ['Bisakah pelanggan memindahkan jadwal atau meminta uang kembali?', 'Jadwal bisa dipindah lewat link di email pelanggan, sebelum batas waktu Anda dan ke jam yang harganya sama atau lebih murah. Permintaan uang kembali hanya ada kalau Anda mengaktifkannya, dan Anda yang memutuskan.'],
        ['Apa yang terjadi kalau paket berbayar saya berakhir?', 'Usaha Anda lanjut di paket Basic dan tidak ada data yang dihapus. Fitur di luar Basic terkunci, lalu kembali seperti semula saat Anda berlangganan lagi.'],
    ]));
@endphp

<section id="tanya-jawab" aria-labelledby="faq-title" class="mt-20 bg-bq-surface md:mt-24">
    <div class="mx-auto grid max-w-[1296px] gap-6 px-4 py-20 md:px-8 md:py-24 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.9fr)] lg:gap-14 xl:px-12">
        <div class="max-lg:contents lg:sticky lg:top-28 lg:self-start">
            <x-public.landing.heading id="faq-title">Pertanyaan sebelum mulai</x-public.landing.heading>
            <p class="max-w-[440px] max-lg:order-2 max-lg:mt-6 lg:mt-4 text-base text-bq-text-muted">Belum terjawab? Tanya langsung ke tim kami di Semarang. Pilih pertanyaan, dan WhatsApp terbuka dengan pesannya. Kami membalas {{ config('support.hours') }}.</p>
            <ul data-reveal class="grid max-lg:order-2 lg:mt-7 justify-items-start gap-3">
                @foreach ($openers as $opener)
                    <li class="lp-bubble-row" style="--order: {{ $loop->index }}"><x-public.landing.whatsapp-link :message="'Halo BookQu. '.$opener" class="lp-opener">{{ $opener }}</x-public.landing.whatsapp-link></li>
                @endforeach
            </ul>
            @if ($team !== [])
                <ul class="mt-8 grid grid-cols-3 gap-3 ">
                    @foreach ($team as $person)
                        <li>
                            @if ($person['photo'])
                                <img src="{{ asset($person['photo']) }}" alt="" loading="lazy" class="aspect-square w-full rounded-[20px] object-cover">
                            @endif
                            <p class="mt-3 text-bq-form font-bold">{{ $person['name'] }}</p>
                            <p class="text-bq-small text-bq-text-muted">{{ $person['role'] }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
        <div class="border-b border-bq-border-strong">
            @foreach ($faqs as [$question, $answer])
                <x-public.landing.question :question="$question" :open="$loop->first">{{ $answer }}</x-public.landing.question>
            @endforeach
        </div>
    </div>
</section>
