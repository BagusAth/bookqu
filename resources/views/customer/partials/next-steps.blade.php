{{-- Numbered next steps after a payment or reservation ended (design A §7.6, §7.8). `steps` is a list of [title, detail]. --}}
<h3 class="text-[15px] font-bold">Langkah berikutnya</h3>
<ol class="mt-3 grid gap-3 text-sm leading-5">
    @foreach ($steps as [$stepTitle, $stepDetail])
        <li class="flex gap-3">
            <span class="grid size-6 shrink-0 place-items-center rounded-full bg-sf-tint-strong text-[13px] font-bold text-sf-primary-text" aria-hidden="true">{{ $loop->iteration }}</span>
            <span class="pt-0.5"><strong class="block">{{ $stepTitle }}</strong><span class="text-sf-muted">{{ $stepDetail }}</span></span>
        </li>
    @endforeach
</ol>
