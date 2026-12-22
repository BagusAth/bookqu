{{-- First day with a free session of a service, in words prepared by App\Actions\Booking\GetNextOpenDays. --}}
@props(['day' => null])

<span {{ $attributes->class(['inline-flex items-center gap-1.5 text-[13px] font-semibold', $day ? 'text-sf-success' : 'text-sf-muted']) }}>
    <x-customer.icon :name="$day ? 'clock' : 'closed'" :size="16" :stroke="2" />
    {{ $day ? 'Kosong '.($day === 'Hari ini' || $day === 'Besok' ? mb_strtolower($day) : $day) : 'Belum ada jadwal kosong' }}
</span>
