{{-- The services of a notice, when there are too many for its title. --}}
<details class="group">
    <summary class="bq-link inline-flex min-h-11 cursor-pointer list-none items-center gap-1.5 [&::-webkit-details-marker]:hidden">Lihat {{ count($names) }} layanan <x-owner.icon name="chevron-down" class="size-4 transition-transform group-open:rotate-180" /></summary>
    <ul class="grid gap-x-6 gap-y-1 @xl/page:grid-cols-2">
        @foreach ($names as $name)<li class="min-w-0 break-words text-bq-ink">{{ $name }}</li>@endforeach
    </ul>
</details>
