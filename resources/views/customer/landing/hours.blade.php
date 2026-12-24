{{-- Opening hours. Signature: Arena lit bars, Etalase a hanging sign, Teduh the path of the sun, Bingkai very large numbers. --}}
@php
    $today = $landing['hours']['today'];
@endphp
@if (! $own)
    <div class="wrap narrow"><h2 data-field="title">{{ $section['title'] }}</h2>@include('customer.landing.hours-table')</div>
@elseif ($template === 'arena')
    <div class="wrap">
        <h2 data-field="title">{{ $section['title'] }}</h2>
        <ul class="bars">
            @foreach ($landing['hours']['week'] as $day)
                <li @class(['today' => $day['today']])>
                    <span>{{ $day['day'] }}</span>
                    <div>
                        @forelse ($day['bars'] as $bar)<i style="left:{{ $bar['left'] }}%;width:{{ $bar['width'] }}%">{{ $bar['label'] }}</i>@empty<em>Tutup</em>@endforelse
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@elseif ($template === 'etalase')
    <div class="wrap open-sign">
        <div class="cord" aria-hidden="true"></div>
        <div class="open-board"><h2 data-field="title">{{ $section['title'] }}</h2>@include('customer.landing.hours-table')</div>
    </div>
@elseif ($template === 'teduh')
    <div class="wrap narrow">
        <h2 data-field="title">{{ $section['title'] }}</h2>
        @if ($today['open'])
            @php
                $angle = M_PI * (1 - $today['progress']);
                [$sunX, $sunY] = [round(400 + 330 * cos($angle), 1), round(350 - 300 * sin($angle), 1)];
            @endphp
            <div class="arc">
                <svg viewBox="0 0 800 380" role="img" aria-label="{{ $today['status'] }}">
                    <path d="M70 350A330 300 0 0 1 730 350" fill="var(--soft)" stroke="var(--i3)" stroke-width="5" stroke-dasharray="1 15" stroke-linecap="round"/>
                    <path d="M0 350H800" stroke="var(--line)" stroke-width="3"/>
                    <circle cx="{{ $sunX }}" cy="{{ $sunY }}" r="52" fill="var(--a2)" opacity=".6"/><circle cx="{{ $sunX }}" cy="{{ $sunY }}" r="32" fill="var(--accent)"/>
                </svg>
                <b class="l">{{ $today['from'] }}</b><b class="r">{{ $today['until'] }}</b><p>{{ $today['status'] }}</p>
            </div>
        @endif
        @include('customer.landing.hours-table')
    </div>
@else
    <div class="wrap big"><h2 data-field="title">{{ $section['title'] }}</h2>@include('customer.landing.hours-table', ['class' => ''])</div>
@endif
