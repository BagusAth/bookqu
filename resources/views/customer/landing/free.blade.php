{{-- A section the owner adds: a title, a text and one picture. --}}
<div @class(['wrap duo', 'flip' => $section['layout'] === 'right', 'solo' => $section['picture'] === null])>
    @if ($section['picture'])<x-customer.landing.picture :picture="$section['picture']" />@endif
    <div>
        @if ($section['title'] !== '')<h2 data-field="title">{{ $section['title'] }}</h2>@endif
        <p class="copy" data-field="text">{{ $section['text'] }}</p>
    </div>
</div>
