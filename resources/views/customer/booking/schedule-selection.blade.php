@extends('customer.layouts.booking-shell')

@section('title', 'Pilih jadwal')
@section('immersive', true)
@section('bottom_bar', true)

@php
    $storefront = \App\Support\CustomerBookingRoutes::url('customer.booking.program', $tenant->slug);
    $serviceMeta = ($service->durasi ?? 60).' '.($service->satuan_durasi ?: 'menit').' per sesi'.($service->max_people ? ' · Maksimal '.$service->max_people.' orang' : '');
    $priceUnit = 'per '.($service->satuan_harga ?: 'sesi');
    $scheduleConfig = [
        'slotsUrl' => \App\Support\CustomerBookingRoutes::url('customer.booking.schedule-slots', $tenant->slug).($selectedStaffId ? '?staff='.$selectedStaffId : ''),
        'initialDate' => $selectedDate,
        'initialDateLabel' => $selectedDateLabel,
        'dates' => $dates,
        'initialMorningSlots' => $morningSlots,
        'initialAfternoonSlots' => $afternoonSlots,
        'initialEveningSlots' => $eveningSlots,
        'selectedTimes' => $selectedTimes,
        'basePriceLabel' => $servicePayload['price_label'],
        'selectedScheduleIds' => $selectedScheduleIds,
        'takenTime' => $takenTime = is_string(session('taken_time')) ? substr(session('taken_time'), 0, 5) : null,
    ];
    $scheduleUrl = \App\Support\CustomerBookingRoutes::url('customer.booking.schedule', $tenant->slug);
    // D-032 point 5: with one person there is nothing to choose.
    $staffOptions = count($staffChoices) > 1 ? [['id' => 0, 'name' => 'Siapa saja', 'image_url' => null], ...$staffChoices] : [];
    $selectedStaffName = collect($staffChoices)->firstWhere('id', $selectedStaffId)['name'] ?? 'Siapa saja';
    $groups = [
        ['items' => 'morningSlots', 'label' => 'Pagi'],
        ['items' => 'afternoonSlots', 'label' => 'Siang dan sore'],
        ['items' => 'eveningSlots', 'label' => 'Malam'],
    ];
@endphp

@section('content')
    <x-customer.step-header title="Pilih jadwal" :pattern="$branding['pattern']" :step="2" :back-url="$storefront" back-label="Kembali ke pilih layanan"
        :service="$service->namalayanan" :service-meta="$serviceMeta" :service-image="$servicePayload['image_url']" :change-url="$storefront"
        :logo="$businessLogo ?? null" :initials="$businessInitials ?? null" :home-url="$storefront" />

    <div id="booking-schedule-root" x-data="schedulePicker(@js($scheduleConfig))">
        <form id="booking-schedule-form" method="POST"
            action="{{ \App\Support\CustomerBookingRoutes::url('customer.booking.select-schedule', $tenant->slug) }}"
            @submit="submit($event)"
            class="sf-lift mx-auto grid max-w-[1240px] gap-4 px-4 md:grid-cols-[340px_minmax(0,1fr)] md:items-start md:gap-4 md:px-8 lg:grid-cols-[340px_minmax(0,1fr)_300px] lg:gap-5 lg:px-14">
            @csrf
            <input type="hidden" name="tanggal" :value="selectedDate" value="{{ $selectedDate }}">
            <input type="hidden" name="staff_id" value="{{ $selectedStaffId }}">
            <div hidden>
                <template x-for="slot in sortedSelectedSlots" :key="slot.id">
                    <div>
                        <input type="hidden" name="jam[]" :value="slot.time">
                        <input type="hidden" name="schedule_ids[]" :value="slot.id">
                    </div>
                </template>
            </div>

            @if ($takenTime)
                    <section role="alert" aria-labelledby="judul-diambil" x-show="showsTaken" class="sf-card-raised min-w-0 p-[18px] md:col-span-2 md:p-6">
                        <div class="flex items-start gap-3.5">
                            <span class="grid size-12 shrink-0 place-items-center rounded-sf-chip bg-sf-warning-bg text-sf-warning"><x-customer.icon name="clock" :size="22" /></span>
                            <div class="min-w-0">
                                <h2 id="judul-diambil" class="sf-num text-lg font-bold leading-6">Jam {{ str_replace(':', '.', $takenTime) }} baru saja diambil</h2>
                                <p class="mt-0.5 text-sm text-sf-muted">Pilih jam lain. Data Anda sudah tersimpan.</p>
                            </div>
                        </div>
                        <div class="mt-4 grid grid-cols-3 gap-2" role="group" aria-label="Jam terdekat yang masih kosong" x-show="nearestSlots.length">
                            <template x-for="slot in nearestSlots" :key="slot.id">
                                <button type="button" class="sf-tile sf-time" :aria-pressed="isSlotSelected(slot).toString()" x-on:click="pickNearest(slot)">
                                    <span class="sf-num text-lg leading-6" x-text="startLabel(slot)"></span>
                                    <span class="sf-tile-note sf-num" x-text="'sampai ' + slot.end_time.replace(':', '.')"></span>
                                </button>
                            </template>
                        </div>
                        <p class="mt-4 text-sm" x-show="!nearestSlots.length">Tidak ada jam lain yang kosong di tanggal ini.</p>
                        <button type="button" class="mt-1.5 min-h-11 w-full text-sm font-bold text-sf-primary-text" x-on:click="showsTaken = false; centerSelectedDate()">Lihat semua jam dan tanggal</button>
                    </section>
            @endif

            {{-- Dates in a quiet card, times in the raised one: times are the main thing. --}}
            <div class="sf-card min-w-0 px-4 pb-2 pt-2 md:hidden" x-show="!showsTaken">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold first-letter:uppercase" x-text="stripMonthLabel">Pilih tanggal</h2>
                    <button type="button" class="-mr-1.5 inline-flex min-h-11 items-center gap-2 px-1.5 text-sm font-bold text-sf-primary-text" x-on:click="$dispatch('open-dialog', { id: 'kalender-jadwal', trigger: $el })">
                        <x-customer.icon name="calendar" :size="18" :stroke="2" />
                        Kalender
                    </button>
                </div>
                <x-customer.date-strip :dates="$dates" label="Pilih tanggal" class="-mx-4 px-4" />
            </div>
            <x-customer.month-calendar class="sf-card hidden p-4 md:block" heading-id="kalender-panel" x-show="!showsTaken">
                <p class="mt-3 text-[13px] text-sf-muted" x-show="dates.some(day => day.filled_percent !== null)">Garis kecil menunjukkan seberapa penuh harinya.</p>
            </x-customer.month-calendar>

            <section aria-labelledby="judul-jam" class="sf-card-raised min-w-0 p-[18px] md:p-6" x-show="!showsTaken" x-bind:aria-busy="loadingSlots.toString()">
                <p class="text-[13px] font-semibold text-sf-muted">Pilih waktu (WIB)</p>
                <div class="mt-0.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                    <h2 id="judul-jam" class="text-xl font-bold tracking-[-0.3px] md:text-2xl" x-text="selectedDateFormatted">{{ $selectedDateLabel }}</h2>
                    <span class="sf-pill" data-tone="success" x-show="!loadingSlots && availableCount" x-cloak><span class="sf-num" x-text="availableCount + ' sesi tersedia'"></span></span>
                </div>
                @if ($staffOptions)
                    {{-- Links, not buttons: the server reads the free times of the chosen person. --}}
                    <p id="judul-staf" class="mt-3 text-sm text-sf-muted">Pilih staf</p>
                    <div role="group" aria-labelledby="judul-staf" class="mt-2 mb-4 flex flex-wrap gap-2">
                        @foreach ($staffOptions as $option)
                            @php $isChosen = (int) $selectedStaffId === $option['id']; @endphp
                            <a class="sf-chip" @if ($isChosen) aria-current="true" @endif
                                href="{{ $scheduleUrl }}?staff={{ $option['id'] }}&amp;tanggal={{ $selectedDate }}"
                                x-bind:href="@js($scheduleUrl.'?staff='.$option['id'].'&tanggal=') + selectedDate">
                                @if ($option['image_url'])<img src="{{ $option['image_url'] }}" alt="" class="size-7 rounded-full object-cover">@endif
                                {{ $option['name'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
                <p class="mt-1 flex flex-wrap gap-x-3.5 gap-y-1 text-sm text-sf-muted">
                    <span class="sf-num"><span x-text="priceLine">{{ $servicePayload['price_label'] }}</span> {{ $priceUnit }}</span>
                    <span>Bisa pilih beberapa sesi berurutan</span>
                </p>

                @if ($errors->any() && ! $takenTime)
                    <x-customer.status-note tone="danger" role="alert" class="mt-4">{{ $errors->first() }}</x-customer.status-note>
                @endif
                <div x-show="errorMessage" x-cloak class="mt-4">
                    <x-customer.status-note tone="danger" role="status"><span x-text="errorMessage"></span></x-customer.status-note>
                </div>

                <div x-show="loadingSlots" x-cloak class="mt-4">
                    <div class="grid grid-cols-3 gap-2" aria-hidden="true">
                        @foreach (range(1, 6) as $placeholder)
                            <span class="sf-skeleton h-[68px]"></span>
                        @endforeach
                    </div>
                    <p class="mt-2.5 text-[13px] text-sf-muted">Memuat jam yang tersedia…</p>
                </div>

                <div x-show="!loadingSlots">
                    @foreach ($groups as $group)
                        <div x-show="{{ $group['items'] }}.length" class="mt-5">
                            <h3 class="mb-2 text-sm font-semibold text-sf-muted">{{ $group['label'] }}</h3>
                            <x-customer.time-grid :items="$group['items']" prices="pricesVary" :label="'Jam sesi '.strtolower($group['label'])" />
                        </div>
                    @endforeach

                    <div x-show="allCurrentSlots.length === 0 && !errorMessage" x-cloak role="status"
                        class="mt-4 rounded-sf-card-small bg-sf-page p-[22px] text-center">
                        <p class="text-[15px] font-bold" x-text="closedDay ? 'Tutup di tanggal ini' : 'Tidak ada sesi di tanggal ini'">Tidak ada sesi di tanggal ini</p>
                        <p class="mt-1 break-words text-sm" x-show="closedDay?.closed_reason" x-text="closedDay?.closed_reason"></p>
                        <p class="mt-1 text-[13px] text-sf-muted" x-show="nearestAvailableDay">Coba tanggal terdekat yang masih ada sesi.</p>
                        <p class="mt-1 text-[13px] text-sf-muted" x-show="!nearestAvailableDay">Belum ada sesi yang bisa dipesan. Hubungi bisnis untuk jadwal lain.</p>
                        <button type="button" class="sf-btn sf-btn-sm mt-3.5" x-show="nearestAvailableDay" x-on:click="selectDate(nearestAvailableDay.date)">
                            Lihat <span x-text="nearestAvailableDay?.label"></span>
                        </button>
                        @if ($merchantWaUrl ?? null)
                            <a href="{{ $merchantWaUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn mt-3.5" x-show="!nearestAvailableDay">Tanya lewat WhatsApp</a>
                        @endif
                    </div>
                </div>

                <noscript>
                    <p class="mt-4 text-sm">Aktifkan JavaScript untuk memilih jadwal.</p>
                    @foreach ([...$morningSlots, ...$afternoonSlots, ...$eveningSlots] as $slot)
                        @continue($slot['is_past'])
                        <p class="sf-num text-[13px]">{{ $slot['display_time'] }} · {{ $slot['price_label'] }}</p>
                    @endforeach
                </noscript>
            </section>

            {{-- Desktop: sticky summary. --}}
            <x-customer.summary-panel class="hidden lg:block" :title="$service->namalayanan" :image="$servicePayload['image_url']">
                @if ($staffOptions)
                    <div class="flex justify-between gap-4">
                        <dt class="text-sf-muted">Staf</dt>
                        <dd class="text-right font-bold">{{ $selectedStaffName }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-4">
                    <dt class="text-sf-muted">Tanggal</dt>
                    <dd class="text-right font-bold" x-text="selectedDayShort"></dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-sf-muted">Jam</dt>
                    <dd class="sf-num text-right font-bold" x-text="selectedTimeLabel"></dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-sf-muted">Sesi</dt>
                    <dd class="sf-num text-right font-bold" x-text="selectedSlots.length"></dd>
                </div>
                <x-slot:total><span x-text="selectedSlots.length ? subtotalLabel : '–'">–</span></x-slot:total>
                <x-slot:action>
                    <button type="submit" class="sf-btn sf-btn-lg w-full" disabled
                        :disabled="!selectedSlots.length || loadingSlots || isSubmitting" :aria-busy="isSubmitting.toString()">Lanjut ke data diri</button>
                </x-slot:action>
                <x-slot:note>Tambahan dan kode promo diatur di langkah berikutnya.</x-slot:note>
            </x-customer.summary-panel>

            <x-customer.bottom-bar aria-label="Ringkasan pilihan">
                <x-slot:summary>
                    <p class="text-[13px] leading-[17px] text-sf-muted" x-text="selectedSlots.length ? selectedSlots.length + ' sesi · ' + selectedDayShort : 'Pilih jam untuk melihat total'">Pilih jam untuk melihat total</p>
                    <p class="sf-num text-xl font-bold" x-show="selectedSlots.length" x-cloak x-text="subtotalLabel"></p>
                </x-slot:summary>
                <button type="submit" class="sf-btn sf-btn-lg shrink-0 px-5 min-[380px]:px-6" disabled
                    :disabled="!selectedSlots.length || loadingSlots || isSubmitting" :aria-busy="isSubmitting.toString()">Lanjutkan</button>
            </x-customer.bottom-bar>
        </form>

        <x-customer.sheet id="kalender-jadwal" title="Pilih tanggal">
            <x-customer.month-calendar heading-id="kalender-lembar" select="pickFromCalendar" />
        </x-customer.sheet>
    </div>
@endsection

@section('scripts')
    @vite(['resources/js/shared/ui.js', 'resources/js/customer/schedule.js'])
@endsection
