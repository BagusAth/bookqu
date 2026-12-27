{{-- Questions and answers. --}}
<div class="wrap faq">
    <h2 data-field="title">{{ $section['title'] }}</h2>
    <div data-field="items">
        @foreach ($section['items'] as $question)
            <details @if ($loop->first) open @endif><summary>{{ $question['title'] }}</summary><p>{{ $question['text'] }}</p></details>
        @endforeach
    </div>
</div>
