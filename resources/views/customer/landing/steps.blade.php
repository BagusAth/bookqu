{{-- Three steps to a booking. Signature: Arena a play drawn on a board, Etalase tickets, Teduh stepping stones, Bingkai a contact sheet. --}}
@php
    $list = $own ? ['arena' => '', 'etalase' => 'stubs', 'teduh' => 'stones', 'bingkai' => 'contact-sheet'][$template] : 'step-row';
@endphp
<div class="wrap">
    <h2 data-field="title">{{ $section['title'] }}</h2>
    <div @class(['tactics' => $list === ''])>
        @if ($list === '')
            <svg class="stroke" viewBox="0 0 1100 300" preserveAspectRatio="none" aria-hidden="true"><path d="M70 220C180 60 300 60 400 120S600 260 730 170S930 40 1030 70" vector-effect="non-scaling-stroke"/></svg>
        @endif
        <ol class="{{ $list }}" data-field="items">
            @foreach ($section['items'] as $step)
                <li>
                    @if ($list === 'contact-sheet')
                        <div class="shot">
                            <x-customer.landing.picture :picture="$section['pictures'][$loop->index + 1]" />
                            <span>{{ $loop->iteration }}</span>
                            @if ($loop->last)
                                <svg viewBox="0 0 320 240" preserveAspectRatio="none" aria-hidden="true"><path d="M40 60C90 6 250 4 292 70S270 232 150 230S-10 170 24 92S150 -4 260 30" fill="none" stroke="var(--accent)" stroke-width="7" stroke-linecap="round"/></svg>
                            @endif
                        </div>
                    @else
                        <b @class(['token' => $list === ''])>{{ $loop->iteration }}</b>
                    @endif
                    <div><h3>{{ $step['title'] }}</h3><p>{{ $step['text'] }}</p></div>
                </li>
            @endforeach
        </ol>
    </div>
</div>
