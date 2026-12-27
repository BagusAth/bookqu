{{-- Questions before signing up, and one way to ask a person. Names and photos come from config/support.php and stay away while that list is empty. Every answer follows product.md §5-§7; the figures of Basic come from the plan cards. --}}
@php
    $basic = collect($planCards)->firstWhere('key', 'basic');
    $minimum = \App\Support\Rupiah::format(config('payouts.min_amount', 10000));
    $payoutTime = config('support.payout_time');
    $team = config('support.team');
    $faqs = array_values(array_filter([
        ['Siapa yang memegang uang saya?', "Penyedia pembayaran memproses uangnya, lalu tercatat sebagai saldo Anda di BookQu. Anda bisa mengajukan pencairan mulai {$minimum}. Tim kami memeriksa dan mentransfernya."],
        $payoutTime ? ['Kapan uang saya cair?', 'Dalam '.$payoutTime.' setelah Anda mengajukan pencairan.'] : null,
        ['Pelanggan saya terbiasa chat. Bagaimana?', 'Balas chatnya dengan link Anda. Link terbuka di browser, tanpa aplikasi dan tanpa akun. Yang tetap memesan lewat chat bisa Anda catat sendiri.'],
        ['Pelanggan saya membayar di tempat, bisa?', 'Bisa, kalau Anda yang mencatat bookingnya. Jamnya ikut tertutup, dan jatah booking online tidak berkurang. Booking lewat link dibayar penuh saat memesan.'],
        ["Bagaimana kalau {$basic['bookings']} booking di Basic habis?", 'Halaman Anda tetap terbuka dan pelanggan diarahkan ke WhatsApp Anda. Anda tetap bisa mencatat booking sendiri. Tunggu bulan berikutnya, atau naik ke Basic+.'],
        ['Bisakah jadwal dipindah atau uang dikembalikan?', 'Pelanggan bisa pindah ke jam yang harganya sama atau lebih murah, sebelum batas waktu Anda. Permintaan uang kembali hanya ada kalau Anda mengaktifkannya, dan Anda yang memutuskan. Kalau Anda yang membatalkan, uang pelanggan kembali penuh.'],
        ['Bagaimana kalau saya berhenti berlangganan?', 'Usaha Anda lanjut di Basic yang gratis. Data tidak dihapus. Fitur di luar Basic terkunci sampai Anda berlangganan lagi.'],
        ['Siapa yang bisa melihat data pelanggan saya?', 'Anda dan akun tim yang Anda undang. Usaha lain tidak bisa melihatnya, dan BookQu tidak menjualnya.'],
    ]));
@endphp

<section id="tanya-jawab" aria-labelledby="faq-title" class="bg-bq-surface">
    <div class="mx-auto grid max-w-[1296px] gap-8 px-4 py-20 md:px-8 md:py-24 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.9fr)] lg:gap-14 xl:px-12">
        <div class="lg:sticky lg:top-28 lg:self-start">
            <x-public.landing.heading id="faq-title">Pertanyaan sebelum mulai</x-public.landing.heading>
            <p class="mt-4 max-w-[36ch] text-base text-bq-text-muted">Tim kami di Semarang membalas {{ config('support.hours') }}.</p>
            <x-public.landing.whatsapp-link class="bq-btn bq-btn-soft mt-5 min-h-12 text-bq-form" />
            @if ($team !== [])
                <ul class="mt-8 grid grid-cols-3 gap-3">
                    @foreach ($team as $person)
                        <li>
                            @if ($person['photo'])
                                <img src="{{ asset($person['photo']) }}" alt="" loading="lazy" class="aspect-square w-full rounded-bq-panel object-cover">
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
