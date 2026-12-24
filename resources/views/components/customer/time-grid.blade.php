{{--
    Time buttons (design A §6), the main thing on the schedule pages: large start time, then the note from the server
    (Penuh, Sisa n tempat) or the end time. `aria-pressed`; the full range is the accessible name. Rendered from an
    Alpine collection of server-prepared slots (`id`, `time` or `jam_mulai`, `end_time` or `jam_selesai`, `display_time`,
    `is_available`, optional `detail`); the page script provides `isSlotSelected()` and `selectSlot()`.
    `prices` is an optional Alpine condition that adds each slot's `price_label` when the times of a day cost
    different amounts. Availability comes from the server only.
--}}
@props(['items' => 'timeSlots', 'label' => 'Pilih jam', 'prices' => null])

<div role="group" aria-label="{{ $label }}" {{ $attributes->class('grid grid-cols-3 gap-2 lg:gap-2.5') }}>
    <template x-for="slot in {{ $items }}" :key="slot.id">
        <button type="button" class="sf-tile sf-time"
            :disabled="!slot.is_available" :aria-pressed="String(!!isSlotSelected(slot))"
            :aria-label="(slot.display_time || slot.time_range) + ' WIB' + (slot.detail ? ', ' + slot.detail : ''){{ $prices ? " + ({$prices} ? ', ' + slot.price_label : '')" : '' }}"
            @click="selectSlot(slot)">
            <span class="sf-time-mark" aria-hidden="true"><x-customer.icon name="check" :size="12" :stroke="3.2" /></span>
            <span class="sf-num whitespace-nowrap text-[19px] leading-6" x-text="String(slot.time || slot.jam_mulai || slot.display_time || '').slice(0, 5).replace(':', '.')"></span>
            <span class="sf-tile-note sf-num whitespace-nowrap" x-show="slot.detail || slot.end_time || slot.jam_selesai" x-text="slot.detail || 'sampai ' + String(slot.end_time || slot.jam_selesai || '').slice(0, 5).replace(':', '.')"></span>
            @if ($prices)
                <span class="sf-tile-note sf-num whitespace-nowrap" x-show="{{ $prices }}" x-text="slot.price_label"></span>
            @endif
        </button>
    </template>
</div>
