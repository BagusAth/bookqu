{{--
    A list that has never had anything in it (Variation 4): a picture of what will come, one sentence, one action,
    and what the owner will see here later. For "no result" use x-ui.empty instead.
    `scene` is a file name in public/images/layanan; `hints` is [[icon, title, text], …].
--}}
@props(['title', 'description', 'scene' => 'ruang', 'hints' => []])

<div {{ $attributes->class('grid grid-cols-[minmax(0,1fr)] gap-4') }}>
    <section class="bq-ringed grid items-center gap-5 rounded-bq-panel bg-bq-primary-light p-5 sm:p-7 @2xl/page:grid-cols-[minmax(0,15rem)_minmax(0,1fr)] @2xl/page:gap-8">
        <img src="{{ asset('images/layanan/'.$scene.'.svg') }}" alt="" class="aspect-6/5 w-full max-w-60 -rotate-3 rounded-bq-panel object-cover shadow-bq">
        <div class="grid justify-items-start gap-2">
            <h2 class="font-bq-heading text-xl font-bold text-bq-ink text-balance">{{ $title }}</h2>
            <p class="max-w-prose text-bq-form text-bq-text-muted text-pretty">{{ $description }}</p>
            @isset($action)<div class="mt-2 flex flex-wrap gap-2">{{ $action }}</div>@endisset
        </div>
    </section>
    @if ($hints !== [])
        <div class="grid gap-2">
            <p class="text-bq-text-muted">Nanti di sini Anda melihat</p>
            <ul class="grid gap-3 @2xl/page:grid-cols-3">
                @foreach ($hints as [$icon, $heading, $text])
                    <li class="flex items-start gap-3 rounded-bq-panel border border-dashed border-bq-selected-border px-4 py-3.5">
                        <x-owner.icon :name="$icon" class="mt-0.5 size-5 shrink-0 text-bq-primary" />
                        <span class="min-w-0"><b class="block text-bq-ink">{{ $heading }}</b><span class="block text-bq-small text-bq-text-muted">{{ $text }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
