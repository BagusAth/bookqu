{{-- Title, text, booking button and today's status of the opening, the same in every layout. --}}
@php($today = $landing['hours']['today'])
<div class="hero-text">
    <h1 @class(['long' => mb_strlen($section['title']) > 34]) data-field="title">{{ $section['title'] }}</h1>
    @if ($section['text'] !== '')<p data-field="text">{{ $section['text'] }}</p>@endif
    <div class="hero-actions">
        <a class="btn" href="{{ $storefrontUrl }}" data-field="button">{{ $section['button'] }}</a>
        @if ($today)<span class="status"><i @class(['on' => $today['open']])></i>{{ $today['status'] }}</span>@endif
    </div>
</div>
