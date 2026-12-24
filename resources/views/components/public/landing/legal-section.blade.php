@props(['number', 'title'])

<section id="section-{{ $number }}" class="mt-8 scroll-mt-24 border-t border-bq-border pt-8">
    <h2 class="text-xl font-bold tracking-[-.01em]">{{ $number }}. {{ $title }}</h2>
    <div class="mt-3 max-w-[65ch] space-y-3 text-base leading-relaxed [&_h3]:pt-1 [&_h3]:font-bold [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-5 [&_ul]:marker:text-bq-primary">{{ $slot }}</div>
</section>
