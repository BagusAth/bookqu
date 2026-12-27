{{--
    Which services something applies to: a checklist with the picture of each service, two columns where there is room.
    `services` is a list of ['id', 'name', 'picture'] or Service models; `chosen` the checked ids; `model` an Alpine
    list for forms that are filled in the browser.
--}}
@php $chosen ??= []; $model ??= null; @endphp
@if (count($services) === 0)
    <p class="text-bq-text-muted">Belum ada layanan. <a class="bq-link" href="{{ route('owner.services.create') }}">Tambah layanan</a></p>
@else
    <div x-data="{
        boxes() { return [...$root.querySelectorAll('input[type=checkbox]')] },
        all() { const boxes = this.boxes(), on = boxes.some((box) => !box.checked); boxes.forEach((box) => { if (box.checked !== on) box.click(); }); },
    }">
        <ul class="grid max-h-80 grid-cols-[repeat(auto-fill,minmax(min(100%,15rem),1fr))] gap-1 overflow-y-auto rounded-bq-control border border-bq-border p-1">
            @foreach ($services as $service)
                @php [$id, $name, $picture] = $service instanceof \App\Models\Service ? [$service->id, $service->namalayanan, $service->picture_url] : [$service['id'], $service['name'], $service['picture'] ?? null]; @endphp
                <li class="min-w-0">
                    <label class="flex min-h-12 cursor-pointer items-center gap-2.5 rounded-bq-small px-2 py-1.5 font-semibold text-bq-ink hover:bg-bq-background has-checked:bg-bq-primary-light has-focus-visible:outline-2 has-focus-visible:outline-bq-primary">
                        <x-ui.service-image :src="$picture" :name="$name" class="size-9 rounded-bq-small" />
                        <span class="line-clamp-2 min-w-0 flex-1 leading-tight" title="{{ $name }}">{{ $name }}</span>
                        <input type="checkbox" name="service_ids[]" value="{{ $id }}" class="size-5 shrink-0 focus-visible:outline-none" @if ($model) x-model="{{ $model }}" @endif @checked(in_array((int) $id, $chosen, true))>
                    </label>
                </li>
            @endforeach
        </ul>
        @if (count($services) > 3)
            <button type="button" class="bq-link inline-flex min-h-11 cursor-pointer items-center" x-on:click="all()">Pilih semua atau kosongkan</button>
        @endif
    </div>
@endif
