<form method="GET" action="{{ route('owner.calendar') }}" class="grid gap-5">
    <input type="hidden" name="view" value="{{ $view }}">
    <input type="hidden" name="date" value="{{ $date->toDateString() }}">
    @if ($unitMode)
        <input type="hidden" name="kolom" value="unit">
    @endif
    <div class="grid gap-x-6 gap-y-4 @2xl/page:grid-cols-2">
        <div class="grid content-start gap-4">
            <div class="grid gap-1.5">
                <label for="calendar-filter-service" class="bq-label">Layanan</label>
                <select id="calendar-filter-service" name="service_id" class="bq-input w-full">
                    <option value="">Semua layanan</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" @selected(($filters['service_id'] ?? null) === $service->id)>{{ $service->namalayanan }}</option>
                    @endforeach
                </select>
            </div>
            @if ($units->isNotEmpty())
                <div class="grid gap-1.5">
                    <label for="calendar-filter-unit" class="bq-label">Unit</label>
                    <select id="calendar-filter-unit" name="unit_id" class="bq-input w-full">
                        <option value="">Semua unit</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" @selected(($filters['unit_id'] ?? null) === $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
        <fieldset>
            <legend class="bq-label mb-1.5">Status</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (['' => 'Semua', 'available' => 'Kosong'] + $statuses as $value => $statusLabel)
                    <label class="cursor-pointer">
                        <input type="radio" name="status" value="{{ $value }}" @checked(($filters['status'] ?? '') === (string) $value) class="peer sr-only">
                        <span class="bq-chip border border-bq-border-strong peer-checked:border-bq-primary peer-checked:bg-bq-primary peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-bq-primary">{{ $statusLabel }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    </div>
    @if ($scheduleUrl)
        <p class="md:hidden"><a class="bq-link inline-flex min-h-11 items-center gap-2" href="{{ $scheduleUrl }}"><x-owner.icon name="clock" class="size-4.5" />Atur jam buka</a></p>
    @endif
    <div class="flex justify-end gap-2">
        <a class="bq-btn bq-btn-secondary" href="{{ route('owner.calendar', ['view' => $view, 'date' => $date->toDateString()] + ($unitMode ? ['kolom' => 'unit'] : [])) }}">Hapus filter</a>
        <x-ui.button type="submit" variant="primary">Terapkan</x-ui.button>
    </div>
</form>
