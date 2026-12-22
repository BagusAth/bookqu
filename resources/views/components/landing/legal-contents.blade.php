@props(['sections'])

<nav aria-label="Daftar isi" {{ $attributes }}>
    <ol>
        @foreach ($sections as $section)
            <li><a href="#section-{{ $loop->iteration }}" class="flex min-h-11 items-center gap-3 rounded-bq-control px-3 text-bq-body text-bq-text-muted hover:bg-bq-primary-light hover:text-bq-ink lg:min-h-10"><span class="bq-num w-5 shrink-0 font-bold text-bq-primary">{{ $loop->iteration }}</span>{{ $section }}</a></li>
        @endforeach
    </ol>
</nav>
