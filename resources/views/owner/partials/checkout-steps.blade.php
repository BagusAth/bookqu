<nav aria-label="Tahapan pembelian">
    <ol class="flex items-center gap-2 text-bq-body sm:gap-3">
        @foreach (['Pesanan', 'Pembayaran', 'Invoice'] as $label)
            <li class="flex items-center gap-2 sm:gap-3" @if ($loop->iteration === $step) aria-current="step" @endif>
                <span aria-hidden="true" @class(['bq-num grid size-8 shrink-0 place-items-center rounded-bq-control font-bold',
                    'bg-bq-primary text-white' => $loop->iteration === $step,
                    'bg-bq-surface text-bq-text-muted' => $loop->iteration > $step,
                    'bg-bq-success-bg text-bq-success' => $loop->iteration < $step])>
                    @if ($loop->iteration < $step)<x-owner.icon name="check" class="size-4" />@else{{ $loop->iteration }}@endif
                </span>
                <span @class(['font-bold text-bq-ink' => $loop->iteration === $step, 'text-bq-text-muted max-sm:sr-only' => $loop->iteration !== $step])>{{ $label }}</span>
                @unless ($loop->last)<span class="h-px w-6 bg-bq-border sm:w-10" aria-hidden="true"></span>@endunless
            </li>
        @endforeach
    </ol>
</nav>
