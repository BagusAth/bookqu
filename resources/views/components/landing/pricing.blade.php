@php
    $planCopy = [
        'basic' => ['title' => 'Mulai rapikan booking bisnismu.', 'body' => 'Halaman booking, jadwal, dan pembayaran online untuk bisnis yang baru mulai.', 'fit' => 'bisnis jasa yang baru beralih dari booking manual.', 'heading' => 'Semua kebutuhan booking dasar'],
        'basic-plus' => ['title' => 'Bisnismu berkembang, sistemnya ikut berkembang.', 'body' => 'Tim kecil, laporan, dan data pelanggan dalam satu tempat.', 'fit' => 'satu lokasi dengan beberapa staf dan booking yang mulai ramai.', 'heading' => 'Semua di Basic, ditambah'],
        'premium' => ['title' => 'Siap bawa bisnismu naik kelas.', 'body' => 'Kontrol penuh atas tim, domain, dan tampilan bisnis Anda.', 'fit' => 'bisnis dengan tim besar dan merek sendiri.', 'heading' => 'Semua di Basic+, ditambah'],
    ];
    $defaultTab = max(0, (int) array_search(true, array_column($planCards, 'recommended'), true));
@endphp
<section id="pricing" class="py-24 px-4 sm:px-6 lg:px-8 bg-slate-50" x-data="{ activeMobileTab: {{ $defaultTab }} }">
    <div class="max-w-7xl mx-auto">
        <!-- Header Section -->
        <div class="text-center mb-12 sm:mb-16 animate-fade-in">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4 tracking-tight">
                Pilih Paket Sesuai Kebutuhan
            </h2>
            <p class="text-base md:text-lg text-gray-500 max-w-2xl mx-auto">
                Mulai gratis dengan Basic, lalu naikkan paket saat bisnis Anda berkembang.
            </p>
        </div>

        <!-- Mobile Segmented Tab Switcher (< 1024px) -->
        <div class="block lg:hidden max-w-sm mx-auto mb-8 px-2">
            <div class="bg-slate-200/90 p-1.5 rounded-2xl flex items-center justify-between gap-1 shadow-inner border border-slate-300/50">
                @foreach ($planCards as $card)
                    <button type="button"
                        @click="activeMobileTab = {{ $loop->index }}; $dispatch('set-active-pricing', {{ $loop->index }})"
                        :class="activeMobileTab === {{ $loop->index }} ? 'bg-white text-[#4F46E5] shadow-sm font-bold' : 'text-slate-600 font-medium hover:text-slate-900'"
                        :aria-pressed="activeMobileTab === {{ $loop->index }}"
                        class="flex-1 py-2.5 px-3 text-xs sm:text-sm rounded-xl transition-all duration-200 text-center cursor-pointer">
                        {{ $card['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Pricing Cards Container -->
        <div class="pricing-container grid grid-cols-1 lg:grid-cols-3 gap-8 max-w-6xl mx-auto mt-6 lg:mt-12 items-stretch" id="pricing-grid">
            @foreach ($planCards as $card)
                <div class="pricing-card {{ $card['recommended'] ? 'is-active' : '' }} rounded-[2rem] p-7 sm:p-9 flex-col justify-between relative"
                    :class="activeMobileTab === {{ $loop->index }} ? 'flex' : 'hidden lg:flex'"
                    data-index="{{ $loop->index }}" data-plan="{{ $card['key'] }}">
                    <div>
                        <div class="flex justify-between items-center mb-3">
                            <h3 class="text-lg font-bold text-gray-900 tracking-tight">{{ $card['label'] }}</h3>
                            @if ($card['recommended'])
                                <span class="bg-[#4F46E5] text-white text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide shadow-sm">Disarankan</span>
                            @endif
                        </div>
                        <div class="flex items-baseline mb-4">
                            <span class="text-3xl sm:text-4xl font-extrabold text-gray-900 tracking-tight">{{ $card['price'] === 0 ? 'Gratis' : 'Rp'.number_format($card['price'], 0, ',', '.') }}</span>
                            @if ($card['price'] > 0)
                                <span class="text-gray-500 font-medium ml-1.5 text-sm">/ bulan</span>
                            @endif
                        </div>
                        <p class="text-sm font-semibold text-gray-900 mb-1">{{ $planCopy[$card['key']]['title'] ?? '' }}</p>
                        <p class="text-xs sm:text-sm text-gray-600 leading-relaxed min-h-[40px]">{{ $planCopy[$card['key']]['body'] ?? '' }}</p>
                        <div class="mt-4 rounded-xl p-3 text-xs leading-relaxed bg-slate-100/90 border border-slate-200 text-slate-700">
                            <span class="font-bold text-slate-900">Cocok untuk:</span> {{ $planCopy[$card['key']]['fit'] ?? '' }}
                        </div>
                        <div class="mt-6 pt-5 border-t border-gray-100">
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3.5">{{ $planCopy[$card['key']]['heading'] ?? '' }}</p>
                            <x-plan-features :plan-key="$card['key']" class="text-gray-600 mb-6" />
                        </div>
                    </div>
                    <div class="mt-auto pt-6">
                        <a href="{{ $card['action']['url'] }}" class="{{ $card['action']['class'] }}">{{ $card['action']['label'] }}</a>
                        @if ($card['action']['show_login'])
                            <div class="mt-2.5 text-center">
                                <a href="{{ route('login') }}" class="text-xs text-slate-500 hover:text-indigo-600 font-medium transition-colors">Sudah punya akun? Masuk</a>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
