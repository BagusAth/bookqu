{{-- Rating of one review on the landing page. --}}
@props(['rating'])

<span class="stars" role="img" aria-label="{{ $rating }} dari 5 bintang">{{ str_repeat('★', $rating) }}<i>{{ str_repeat('★', 5 - $rating) }}</i></span>
