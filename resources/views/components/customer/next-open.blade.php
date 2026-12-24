{{-- First free session of a service, in words prepared by App\Actions\Booking\GetNextOpenDays. --}}
@props(['day' => null])

<span {{ $attributes->class(['relative inline-flex items-center gap-1.5 text-[13px] font-semibold', $day ? 'text-sf-success' : 'text-sf-muted']) }}>
    <x-customer.icon :name="$day ? 'clock' : 'closed'" :size="16" :stroke="2" />
    @if ($day)<span><span class="sr-only">Kosong terdekat </span>{{ $day }}</span>@else Belum ada jadwal kosong @endif
</span>
