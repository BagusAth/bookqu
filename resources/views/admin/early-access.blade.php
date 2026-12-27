@extends('admin.layouts.app')

@section('title', 'Early access')

@section('content')
    <x-owner.page-header title="Pendaftar early access"
        purpose="Bisnis yang mendaftar lewat halaman early access. Hubungi lewat WhatsApp untuk mulai setup." />

    <x-ui.panel title="Waktu tutup pendaftaran"
        :description="$isOpen ? 'Pendaftaran dibuka sampai '.$closesAtLabel.'.' : 'Pendaftaran sudah ditutup sejak '.$closesAtLabel.'.'">
        <form method="POST" action="{{ route('admin.early-access.closing') }}" class="flex flex-wrap items-end gap-2">
            @csrf
            @method('PATCH')
            <label for="early-access-closes-at" class="grid gap-1 text-bq-small">
                Tanggal dan jam tutup (WIB)
                <x-ui.input id="early-access-closes-at" type="datetime-local" name="closes_at" required
                    :value="old('closes_at', $closesAt->format('Y-m-d\\TH:i'))" />
            </label>
            <x-ui.button type="submit">Simpan</x-ui.button>
            @if ($isOpen)
                <x-ui.button variant="ghost" class="text-bq-danger hover:bg-bq-danger-bg" x-data x-on:click="$dispatch('open-confirm', { title: 'Tutup pendaftaran sekarang?', message: 'Halaman early access langsung berhenti menerima pendaftar. Anda bisa membukanya lagi dengan mengisi waktu tutup yang baru.', formId: 'early-access-close-now', confirmText: 'Tutup sekarang', tone: 'danger', trigger: $el })">Tutup sekarang</x-ui.button>
            @endif
        </form>
        @if ($isOpen)
            <form method="POST" action="{{ route('admin.early-access.closing') }}" id="early-access-close-now" class="hidden">
                @csrf
                @method('PATCH')
                <input type="hidden" name="closes_at" value="{{ now('Asia/Jakarta')->format('Y-m-d\\TH:i') }}">
            </form>
        @endif
        @error('closes_at')<p role="alert" class="mt-2 text-bq-small text-bq-danger">{{ $message }}</p>@enderror
    </x-ui.panel>

    <x-ui.panel title="Pengunjung 30 hari terakhir" description="Dihitung per tab browser, jadi angkanya perkiraan. Tidak ada data pribadi yang disimpan.">
        @if (! $visitors['hasVisits'])
            <x-ui.empty icon="chart" title="Belum ada kunjungan yang tercatat." />
        @else
            @php $most = max([1, ...array_column($visitors['steps'], 'total')]); @endphp
            <div class="grid gap-x-10 gap-y-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                <div class="min-w-0">
                    <ol class="grid gap-3" aria-label="Dari halaman depan sampai membuat akun">
                        @foreach ($visitors['steps'] as $step)
                            <li>
                                <div class="flex items-baseline justify-between gap-3 text-bq-body">
                                    <span class="min-w-0">{{ $step['label'] }}</span>
                                    <span class="bq-num font-bold">{{ number_format($step['total'], 0, ',', '.') }}</span>
                                </div>
                                <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-bq-surface-2" aria-hidden="true">
                                    <div class="h-full rounded-full bg-bq-data" style="width: {{ round($step['total'] / $most * 100, 1) }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                    <p class="mt-4 flex items-baseline justify-between gap-3 border-t border-bq-border pt-3 text-bq-body text-bq-text-muted">
                        <span class="min-w-0">Membuka halaman demo</span>
                        <span class="bq-num font-bold">{{ number_format($visitors['demoPage'], 0, ',', '.') }}</span>
                    </p>
                </div>
                @if ($visitors['sources'] !== [])
                    <div class="min-w-0">
                        <h3 class="text-bq-body font-bold">Asal kunjungan</h3>
                        <p class="text-bq-small text-bq-text-muted">Gabungan halaman depan, demo, dan early access.</p>
                        <dl class="mt-2 divide-y divide-bq-border text-bq-body">
                            @foreach ($visitors['sources'] as $source)
                                <div class="flex items-baseline justify-between gap-3 py-2">
                                    <dt class="min-w-0">{{ $source['label'] }}</dt>
                                    <dd class="bq-num font-bold">{{ number_format($source['total'], 0, ',', '.') }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif
            </div>
        @endif
    </x-ui.panel>

    <section class="bq-panel min-w-0" aria-labelledby="signups-title">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-bq-border px-4 py-4 sm:px-5">
            <div class="min-w-0">
                <h2 id="signups-title" class="text-bq-section text-bq-ink">{{ number_format($search !== '' ? $signups->total() : $total, 0, ',', '.') }} {{ $search !== '' ? 'hasil' : 'pendaftar' }}</h2>
                <p class="text-bq-text-muted">
                    @if ($search !== '')
                        Untuk "{{ $search }}" dari {{ number_format($total, 0, ',', '.') }} pendaftar. <a href="{{ route('admin.early-access') }}" class="bq-link">Tampilkan semua</a>
                    @else
                        Terbaru di atas.
                    @endif
                </p>
            </div>
            <form method="GET" role="search" class="flex w-full items-center gap-2 sm:w-auto">
                <label for="early-access-search" class="sr-only">Cari pendaftar</label>
                <x-ui.input id="early-access-search" type="search" name="q" :value="$search" maxlength="100"
                    placeholder="Nama, bisnis, atau email" class="min-w-0 flex-1 sm:w-72" />
                <x-ui.button type="submit" icon="search">Cari</x-ui.button>
            </form>
        </div>

        @if ($signups->isEmpty())
            <x-ui.empty icon="user"
                :title="$search !== '' ? 'Tidak ada pendaftar yang cocok' : 'Belum ada pendaftar early access'"
                :description="$search !== '' ? 'Coba kata kunci lain atau tampilkan semua pendaftar.' : 'Pendaftar dari halaman early access akan muncul di sini.'" />
        @else
            <ul class="divide-y divide-bq-border">
                @foreach ($signups as $signup)
                    <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 px-4 py-3.5 text-bq-body sm:px-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,2fr)_minmax(0,3fr)_9rem_9.5rem]">
                        <p class="truncate text-bq-form font-bold" title="{{ $signup->full_name }}">{{ $signup->full_name }}</p>
                        <p class="bq-num text-right text-bq-text-muted lg:order-3 lg:text-left">{{ $signup->created_at?->translatedFormat('j M Y, H.i') }}</p>
                        <div class="min-w-0 max-lg:col-span-2">
                            <p class="truncate" title="{{ $signup->business_name }}">{{ $signup->business_name }}</p>
                            <p class="truncate text-bq-text-muted">{{ $signup->business_type }}</p>
                        </div>
                        <div class="min-w-0 max-lg:col-span-2 lg:order-2">
                            <a href="{{ $signup->whatsappUrl() }}" target="_blank" rel="noopener noreferrer"
                                class="bq-num inline-flex min-h-11 items-center gap-1.5 font-bold text-bq-primary hover:underline lg:min-h-8"
                                aria-label="Chat WhatsApp {{ $signup->full_name }} di {{ $signup->whatsapp_number }}">
                                <x-owner.icon name="whatsapp" class="size-4" />{{ $signup->whatsapp_number }}
                            </a>
                            <p><a href="mailto:{{ $signup->email }}" class="block truncate text-bq-text-muted hover:text-bq-ink" title="{{ $signup->email }}">{{ $signup->email }}</a></p>
                        </div>
                        <div class="max-lg:col-span-2 lg:order-4">
                            @if ($signup->invited_at)
                                <span class="bq-num text-bq-text-muted">Diundang {{ $signup->invited_at->translatedFormat('j M Y') }}</span>
                            @else
                                <form method="POST" action="{{ route('admin.early-access.invited', $signup) }}">
                                    @csrf @method('PATCH')
                                    <x-ui.button type="submit" size="sm">Tandai diundang</x-ui.button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{ $signups->links() }}
@endsection
