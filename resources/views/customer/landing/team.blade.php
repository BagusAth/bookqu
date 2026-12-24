{{-- Bookable staff. Without a photo the initials show; no face is made up. --}}
<div class="wrap">
    <h2 data-field="title">{{ $section['title'] }}</h2>
    <ul class="team {{ $own ? 'team-own' : 'team-row' }}">
        @foreach ($section['items'] as $person)
            <li>
                <div class="pic">
                    @if ($person['photo'])<img src="{{ $person['photo'] }}" alt="" loading="lazy">@else<span class="initials" aria-hidden="true">{{ $person['initials'] }}</span>@endif
                </div>
                <h3>{{ $person['name'] }}</h3>
            </li>
        @endforeach
    </ul>
</div>
