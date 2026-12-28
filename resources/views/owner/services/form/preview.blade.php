{{-- What customers see while the owner types, and the three switches about showing it. --}}
<section id="pratinjau-layanan" tabindex="-1" class="scroll-mt-20 rounded-bq-panel bg-bq-primary-light p-4 sm:p-5" aria-label="Yang dilihat pelanggan">
    <p class="mb-3 font-semibold text-bq-ink">Yang dilihat pelanggan</p>
    <div class="overflow-clip rounded-bq-panel bg-bq-surface shadow-bq" x-bind:class="active ? '' : 'opacity-60'">
        <div class="relative">
            <img src="{{ $values['imageUrl'] ?? $defaultPicture }}" x-bind:src="picture" alt="" class="h-37 w-full object-cover object-[50%_32%]">
            <span x-show="popular" @unless ($preview['popular']) x-cloak @endunless class="bq-picture-badge">Favorit</span>
        </div>
        <div class="p-4">
            <b class="block text-bq-section break-words text-bq-ink" x-text="name.trim() || 'Nama layanan'">{{ $preview['name'] ?: 'Nama layanan' }}</b>
            <span class="block text-bq-text-muted" data-duration-preview x-text="summary">{{ $duration }} {{ $preview['durationUnit'] }}</span>
            <span class="mt-3 flex items-center justify-between gap-3">
                <span class="min-w-0"><b class="bq-num font-bq-display text-2xl leading-7 text-bq-ink" x-text="priceLabel"></b> <span class="text-bq-text-muted" x-text="'/ ' + (unit.trim() || 'sesi')"></span></span>
                <span class="inline-flex min-h-10 shrink-0 items-center rounded-bq-control bg-bq-primary-light px-4 font-bold text-bq-primary" aria-hidden="true">Pilih</span>
            </span>
        </div>
    </div>
    <p x-show="!active" x-cloak class="mt-3 text-bq-small text-bq-text-muted">Belum tampil. Nyalakan "Bisa dipesan" supaya pelanggan melihatnya.</p>
</section>
<section aria-label="Pengaturan tampil" class="bq-panel divide-y divide-bq-border py-1 [&>div]:px-4 [&>div]:py-1.5 sm:[&>div]:px-5">
    <div><input type="hidden" name="is_active" value="0"><x-ui.switch end name="is_active" value="1" label="Bisa dipesan" description="Tampil di halaman booking" :checked="$preview['active']" x-model="active" /></div>
    <div><input type="hidden" name="auto_open_slots" value="0"><x-ui.switch end name="auto_open_slots" value="1" label="Buka slot otomatis" description="Saat disimpan, lalu tiap malam, mengikuti jam buka" :checked="(bool) $value('auto_open_slots')" /></div>
    <div><input type="hidden" name="is_popular" value="0"><x-ui.switch end name="is_popular" value="1" label="Tandai favorit" description="Muncul paling atas" :checked="$preview['popular']" x-model="popular" /></div>
</section>
@foreach (['is_active', 'auto_open_slots', 'is_popular'] as $name)<x-owner.field-error :name="$name" :form="$formKey" />@endforeach
