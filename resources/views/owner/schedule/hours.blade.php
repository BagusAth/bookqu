{{-- Jam buka: one line per day; the bar shows the open hours, tapping it opens the times under it. --}}
@php
    // The first time, hours alone would open nothing (BQ-211): automatic slots are the suggested choice until hours are saved once.
    $suggestAutoOpen = $overview['services'] > 0 && $overview['auto_open'] === 0 && collect($openingHours)->flatten(1)->isEmpty();
    $hoursUnset = collect($openingHours)->flatten(1)->isEmpty();
@endphp
<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,1fr)_19rem]">
    <form class="bq-rows" x-data="scheduleOpeningHours(@js($openingHours), @js($hoursUnset))" data-guard x-bind:data-dirty="(changed || other).toString()"
        action="{{ route('owner.schedule.opening-hours') }}" method="POST" @submit.prevent="save($event.currentTarget)">
        @csrf
        @method('PUT')
        {{-- Nothing filled in yet: one start for the whole week, drawn as dashed bars in the days below. --}}
        <div x-show="allClosed" x-cloak class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 rounded-t-bq-panel bg-bq-primary-light px-4 py-4 sm:px-5">
            <div class="min-w-0 flex-1 basis-56">
                <p class="text-bq-section text-bq-ink">Mulai dari jam yang umum</p>
                <p class="text-bq-text">Setiap hari 09.00 sampai 17.00, lalu sesuaikan.</p>
            </div>
            <x-ui.button variant="primary" class="max-sm:w-full" x-on:click="fillWeek()">Pakai jam ini</x-ui.button>
        </div>
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 px-4 pt-4 pb-2 sm:px-5">
            <h2 class="text-bq-section text-bq-ink">Jam buka mingguan</h2>
            <p x-show="!allClosed" class="text-bq-small text-bq-text-muted"><span class="@2xl/page:hidden">Ketuk satu hari untuk mengubah jamnya.</span><span class="hidden @2xl/page:inline">Tarik ujung batang untuk mengubah jam, atau ketuk untuk mengetik.</span></p>
        </div>
        <div class="hidden grid-cols-[4.5rem_minmax(0,1fr)_3rem] gap-4 px-5 text-bq-small text-bq-text-muted @2xl/page:grid" aria-hidden="true">
            <div class="relative col-start-2 h-5"><template x-for="tick in ticks" :key="tick.label"><span class="absolute -translate-x-1/2 tabular-nums" x-bind:style="'left:' + tick.left + '%'" x-text="tick.label"></span></template></div>
        </div>
        @foreach ($weekdays as $day => $label)
            <div @class(['border-t border-bq-border' => ! $loop->first])>
                <div class="grid grid-cols-[4.5rem_minmax(0,1fr)_3rem] items-center gap-x-3 px-4 py-2 sm:gap-x-4 sm:px-5">
                    <button type="button" class="col-span-2 grid min-h-11 cursor-pointer grid-cols-subgrid items-center text-left" x-on:click="if (dragged) return; edit = edit === {{ $day }} ? null : {{ $day }}" x-bind:aria-expanded="edit === {{ $day }}" aria-controls="hours-{{ $day }}">
                        <b class="text-bq-ink" :class="closed[{{ $day }}] && 'text-bq-text-muted'">{{ $label }}</b>
                        <span class="min-w-0">
                            <span class="block text-bq-text-muted" :class="(!closed[{{ $day }}] || allClosed) && '@2xl/page:sr-only'" x-text="summary({{ $day }})"></span>
                            <span x-show="problems[{{ $day }}]" x-cloak class="block font-semibold text-bq-danger">Jamnya perlu diperbaiki</span>
                            <span x-show="allClosed" x-cloak aria-hidden="true" class="relative hidden h-9 rounded-bq-small bg-bq-background @2xl/page:block">
                                <span class="absolute inset-y-0 flex items-center justify-between rounded-bq-small border-[1.5px] border-dashed border-bq-selected-border px-2.5 text-bq-small font-semibold text-bq-text-muted tabular-nums" x-bind:style="suggested"><span>09.00</span><span>17.00</span></span>
                            </span>
                            <span x-show="!closed[{{ $day }}]" aria-hidden="true" data-hours-bar class="relative mt-1 block h-3 overflow-clip rounded-bq-tiny bg-bq-background @2xl/page:mt-0 @2xl/page:h-9 @2xl/page:rounded-bq-small">
                                <template x-for="segment in segments({{ $day }})" :key="segment.key">
                                    <span class="absolute inset-y-0 flex items-center justify-between overflow-clip rounded-bq-tiny bq-hours-segment bg-bq-primary-border px-2.5 text-bq-small font-bold text-bq-ink tabular-nums @2xl/page:rounded-bq-small" x-bind:style="'left:' + segment.left + '%;width:' + segment.width + '%'">
                                        <span class="bq-hours-grip left-0" x-on:pointerdown="drag($event, {{ $day }}, segment.key, 'opens_at')"></span><span class="bq-hours-grip right-0" x-on:pointerdown="drag($event, {{ $day }}, segment.key, 'closes_at')"></span>
                                        <span class="bq-hours-long" x-text="segment.from"></span><span class="bq-hours-long" x-text="segment.to"></span><span class="bq-hours-short" x-text="segment.short"></span>
                                    </span>
                                </template>
                            </span>
                        </span>
                    </button>
                    <label class="grid min-h-11 cursor-pointer place-items-center">
                        <input type="checkbox" role="switch" class="peer sr-only" :checked="!closed[{{ $day }}]" @change="closed[{{ $day }}] = !$event.target.checked; toggle({{ $day }})" aria-label="{{ $label }} buka">
                        <span aria-hidden="true" class="relative h-7 w-12 rounded-full bg-bq-disabled transition-colors duration-150 after:absolute after:top-[3px] after:left-[3px] after:size-5.5 after:rounded-full after:bg-bq-surface after:transition-transform after:duration-150 peer-checked:bg-bq-data peer-checked:after:translate-x-5 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-bq-primary"></span>
                    </label>
                </div>
                <div id="hours-{{ $day }}" x-on:input="delete problems[{{ $day }}]" x-on:click="if ($event.target.closest('button')) delete problems[{{ $day }}]" x-show="edit === {{ $day }}" x-cloak class="grid gap-3 bg-bq-surface-2 px-4 py-4 sm:px-5">
                    <p x-show="closed[{{ $day }}]" class="text-bq-text-muted">{{ $label }} tidak buka. Nyalakan tombol di kanan untuk membuka.</p>
                    <template x-for="(interval, index) in days[{{ $day }}]" :key="interval.key">
                        <div x-show="!closed[{{ $day }}]" class="flex items-end gap-2">
                            <label class="grid min-w-0 flex-1 gap-1.5 sm:max-w-40"><span class="bq-label" x-text="index ? 'Buka lagi' : 'Buka'"></span>
                                <input class="bq-input w-full tabular-nums" x-model="interval.opens_at" x-bind:aria-invalid="wrong({{ $day }}, index, 'opens_at')" inputmode="numeric" maxlength="5" placeholder="08.00" :disabled="closed[{{ $day }}]"></label>
                            <label class="grid min-w-0 flex-1 gap-1.5 sm:max-w-40"><span class="bq-label" x-text="index < days[{{ $day }}].length - 1 ? 'Istirahat' : 'Tutup'"></span>
                                <input class="bq-input w-full tabular-nums" x-model="interval.closes_at" x-bind:aria-invalid="wrong({{ $day }}, index, 'closes_at')" inputmode="numeric" maxlength="5" placeholder="17.00" :disabled="closed[{{ $day }}]"></label>
                            <button type="button" x-show="days[{{ $day }}].length > 1" class="bq-btn bq-btn-ghost bq-btn-icon" @click="days[{{ $day }}].splice(index, 1)" aria-label="Hapus rentang jam ini"><x-owner.icon name="x" class="size-4.5" /></button>
                        </div>
                    </template>
                    <template x-for="message in problems[{{ $day }}]?.messages ?? []" :key="message"><p data-field-error class="text-bq-body text-bq-danger" x-text="message"></p></template>
                    <p x-show="!closed[{{ $day }}]" class="bq-hint">Isi 24.00 untuk tengah malam. Tutup lewat tengah malam, misalnya 02.00, dihitung hari berikutnya.</p>
                    <div x-show="!closed[{{ $day }}]" class="flex flex-wrap gap-2">
                        <x-ui.button icon="plus" x-bind:disabled="days[{{ $day }}].length >= 6" @click="add({{ $day }})">Tambah istirahat</x-ui.button>
                        <x-ui.button icon="copy" @click="copyToAll({{ $day }})">Salin ke semua hari</x-ui.button>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="grid gap-5 border-t border-bq-border px-4 py-5 sm:px-5 @2xl/page:grid-cols-2" x-on:input="other = true" x-on:change="other = true">
            <fieldset class="grid content-start gap-2">
                <legend class="bq-label mb-2">Slot otomatis</legend>
                <div class="flex flex-wrap gap-2">
                    <x-ui.choice-chip type="radio" name="auto_open_slots" value="1" label="Semua layanan" :checked="$suggestAutoOpen || ($overview['services'] > 0 && $overview['auto_open'] === $overview['services'])" />
                    @if ($overview['auto_open'] > 0 && $overview['auto_open'] < $overview['services'])
                        <x-ui.choice-chip type="radio" name="auto_open_slots" value="" label="{{ $overview['auto_open'] }} dari {{ $overview['services'] }} layanan" checked />
                    @endif
                    <x-ui.choice-chip type="radio" name="auto_open_slots" value="0" label="Mati" :checked="$overview['auto_open'] === 0 && ! $suggestAutoOpen" />
                </div>
                @if ($suggestAutoOpen)<p class="rounded-bq-control bg-bq-primary-light px-3.5 py-2.5 text-bq-ink">Belum menyala. Pilihan ini kami sarankan, dan baru berlaku setelah Anda menekan Simpan jam.</p>@endif
                <p class="bq-hint">Slot mulai besok langsung dibuka saat Anda menyimpan, lalu ditambah setiap malam mengikuti jam buka di atas. <a class="bq-link" href="{{ route('owner.services') }}">Atur per layanan</a></p>
            </fieldset>
            <x-ui.field label="Pelanggan bisa memesan sampai" for="slot-open-days-ahead" hint="Kosongkan untuk mengikuti batas paket, {{ $maxDaysAhead }} hari.">
                <div class="flex items-center gap-2.5">
                    <x-ui.input id="slot-open-days-ahead" name="slot_open_days_ahead" type="number" min="1" max="365" inputmode="numeric" :value="$tenant->slot_open_days_ahead" :placeholder="$maxDaysAhead" class="max-w-28" />
                    <span class="text-bq-text-muted">hari ke depan</span>
                </div>
            </x-ui.field>
        </div>

        <ul role="alert" x-show="errors.length" x-cloak class="mx-4 mb-4 grid gap-1 rounded-bq-control bg-bq-danger-bg px-4 py-3 text-bq-danger sm:mx-5">
            <template x-for="(error, index) in errors" :key="index"><li x-text="error"></li></template>
        </ul>
        <x-ui.savebar x-show="changed || other" x-cloak>
            <span x-show="changed || other" x-cloak class="mr-auto text-bq-text-muted" role="status">Belum disimpan</span>
            <a href="{{ route('owner.schedule', ['tab' => 'hours']) }}" data-discard x-show="changed || other" x-cloak class="bq-btn bq-btn-ghost">Batal</a>
            <button :disabled="busy" class="bq-btn bq-btn-primary" x-text="busy ? 'Menyimpan…' : 'Simpan jam'">Simpan jam</button>
        </x-ui.savebar>
    </form>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
        @if ($priceExample = $daftarlayanan->firstWhere('is_active', true))
            <section class="bq-rows grid gap-4 p-4 sm:p-5" aria-labelledby="price-by-hour">
                <div>
                    <h2 id="price-by-hour" class="text-bq-section text-bq-ink">Harga per jam, {{ $exampleDate->locale('id')->translatedFormat('l, j M') }}</h2>
                    <p class="text-bq-small text-bq-text-muted">{{ $priceExample->namalayanan }}, harga dasar {{ \App\Support\Rupiah::format($priceExample->harga) }}</p>
                </div>
                @if ($hoursUnset)
                    <p class="flex items-center gap-3 rounded-bq-control border-[1.5px] border-dashed border-bq-selected-border px-3.5 py-3 text-bq-text-muted"><x-owner.icon name="clock" class="size-5 shrink-0" />Harga tiap jam muncul di sini setelah jam buka disimpan.</p>
                @else
                <form action="{{ route('owner.schedule.price-simulator') }}" x-data="schedulePriceSimulator(@js((string) $priceExample->id))" x-init="simulate($el)" class="grid gap-3" x-on:submit.prevent>
                    <input type="hidden" name="idlayanan" value="{{ $priceExample->id }}">
                    <input type="hidden" name="tanggal" value="{{ $exampleDate->toDateString() }}">
                    <x-owner.price-day-note />
                    <p x-show="flat" x-cloak class="flex items-center gap-3 rounded-bq-control bg-bq-data-soft px-3.5 py-3"><x-owner.icon name="clock" class="size-5 shrink-0 text-bq-data" /><span><span x-text="status === 'closed' ? 'Semua slot yang dibuka' : 'Semua jam'">Semua jam</span> <b class="text-bq-ink tabular-nums" x-text="rupiah(hours[0]?.price)"></b>, <span x-text="(hours[0]?.rule_label ?? '').toLowerCase()"></span>.</span></p>
                    <div x-show="!flat && hours.length" class="flex h-24 items-end gap-1" aria-hidden="true">
                        <template x-for="bar in bars" :key="bar.time">
                            <span class="flex-1 rounded-sm" :class="bar.raised ? 'bg-bq-data' : 'bg-bq-heat-1'" x-bind:style="'height:' + bar.height + '%'" x-bind:title="bar.time + ', ' + rupiah(bar.price)"></span>
                        </template>
                    </div>
                    <p x-show="!flat && hours.length" class="flex justify-between text-bq-small text-bq-text-muted tabular-nums" aria-hidden="true"><span x-text="bars[0]?.time"></span><span x-text="bars.at(-1)?.time"></span></p>
                    <ul x-show="!flat && hours.length" class="grid gap-1.5">
                        <template x-for="group in groups" :key="group.label">
                            <li class="flex items-baseline gap-2"><span aria-hidden="true" class="size-2.5 shrink-0 rounded-sm" :class="group.raised ? 'bg-bq-data' : 'bg-bq-heat-1'"></span><span class="min-w-0 flex-1 text-bq-small" x-text="group.label"></span><b class="text-bq-ink tabular-nums" x-text="rupiah(group.price)"></b></li>
                        </template>
                    </ul>
                    <p x-show="error" x-cloak x-text="error" class="text-bq-danger" role="alert"></p>
                </form>
                @endif
                <x-ui.button :href="route('owner.schedule', ['tab' => 'prices'])">Ubah aturan harga</x-ui.button>
            </section>
        @endif

        <section class="bq-rows p-4 sm:p-5" aria-labelledby="next-closed">
            <div class="flex items-center justify-between gap-3">
                <h2 id="next-closed" class="text-bq-section text-bq-ink">Libur berikutnya</h2>
                <x-ui.button icon="plus" :href="route('owner.schedule', ['tab' => 'closed', 'buka' => 'close-date'])">Tambah</x-ui.button>
            </div>
            <ul class="mt-3 grid grid-cols-[minmax(0,1fr)] gap-3">
                @forelse ($nextClosed as $date)
                    <li class="flex items-center gap-3"><x-ui.date-tile :day="$date['day']" :month="$date['month']" /><span class="min-w-0"><b class="block truncate text-bq-ink" title="{{ $date['reason'] }}">{{ $date['reason'] ?: 'Tutup' }}</b><span class="block text-bq-small text-bq-text-muted">{{ $date['weekday'] }}, tutup seharian</span></span></li>
                @empty
                    <li class="text-bq-text-muted">Belum ada tanggal tutup.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
