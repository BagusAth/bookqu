@extends('owner.layouts.app')

@section('title', 'Bantuan')

{{--
    Bantuan (BQ-145, owner-portal.md §8.17, FR-HELP-001): questions grouped by page, BookQu's contacts
    from configuration (AC-BNT-01, never written here) and a link to the new owner guide.
--}}

@section('content')
<div class="bq-page" x-data="{ q: '', topic: '', has(text) { return this.q.trim() !== '' && this.q.trim().toLowerCase().split(/\s+/).every((word) => text.includes(word)); }, shown(text, topic) { return this.q.trim() ? this.has(text) : (this.topic === '' || this.topic === topic); }, get none() { return this.q.trim() !== '' && ! [...$root.querySelectorAll('[data-question]')].some((row) => this.has(row.dataset.question)); } }">
    <section class="bq-ringed rounded-bq-panel bg-bq-primary-light px-5 py-7 sm:px-8 sm:py-9" aria-labelledby="help-title">
        <h1 id="help-title" class="text-2xl font-bold text-bq-ink sm:text-3xl">Sedang bingung soal apa?</h1>
        <label class="mt-4 flex h-13 max-w-xl items-center gap-3 rounded-bq-control bg-bq-surface px-4 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-bq-primary">
            <x-owner.icon name="search" class="size-5 shrink-0 text-bq-text-muted" /><span class="sr-only">Cari jawaban</span>
            <input type="search" x-model="q" placeholder="Misalnya: slot, saldo, hapus" class="h-full w-full min-w-0 border-0 bg-transparent p-0 text-bq-form text-bq-ink outline-none focus:ring-0">
        </label>
    </section>

    <div class="flex flex-wrap gap-2" role="group" aria-label="Topik" x-show="! q.trim()">
        @foreach ($topics as $topic)
            <button type="button" x-on:click="topic = topic === @js($topic['name']) ? '' : @js($topic['name'])" x-bind:aria-pressed="topic === @js($topic['name'])" class="bq-chip aria-pressed:bq-selected"><x-owner.icon :name="$topic['icon']" class="size-4.5" />{{ $topic['name'] }}</button>
        @endforeach
    </div>

    @php
        $hasContact = $contacts['whatsappUrl'] || $contacts['email'];
        $offersPlan = ! $hasWhatsappSupport && $canSeePlan;
        $topicIcons = array_column($topics, 'icon', 'name');
    @endphp
    <div @class(['grid grid-cols-[minmax(0,1fr)] items-start gap-4', '@4xl/page:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]' => $hasContact || $offersPlan || $guideUrl])>
        <section class="bq-rows px-4 py-2 sm:px-5" aria-labelledby="faq-title">
            <h2 id="faq-title" class="sr-only">Pertanyaan umum</h2>
            @foreach ($faq as $page => $questions)
                @foreach ($questions as $item)
                    <details class="group border-b border-bq-border last-of-type:border-b-0" data-question="{{ mb_strtolower($page.' '.$item['q'].' '.$item['a']) }}" x-show="shown($el.dataset.question, @js($page))" @if ($loop->parent->first && $loop->first) open @endif>
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 py-3">
                            <span class="flex min-w-0 items-center gap-3"><span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary"><x-owner.icon :name="$topicIcons[$page] ?? 'help'" class="size-5" /></span><span class="font-bold text-bq-ink">{{ $item['q'] }}</span></span>
                            <x-owner.icon name="chevron-down" class="size-4.5 shrink-0 text-bq-text-muted transition-transform group-open:rotate-180" />
                        </summary>
                        <p class="max-w-2xl pb-4 pl-13">{{ $item['a'] }}</p>
                    </details>
                @endforeach
            @endforeach
            <p x-show="none" x-cloak class="py-6 text-bq-text-muted">Belum ada jawaban untuk "<span x-text="q"></span>". Coba kata lain{{ $hasContact ? ', atau tanyakan ke kami' : ' yang lebih singkat' }}.</p>
        </section>

        @if ($hasContact || $offersPlan || $guideUrl)
        <aside class="grid gap-4">
            @if ($hasContact || $offersPlan)
                <section class="bq-rows p-4 sm:p-5" aria-labelledby="contact-title">
                    <h2 id="contact-title" class="text-bq-section text-bq-ink">{{ $hasContact ? 'Masih buntu?' : 'Mau dibantu langsung?' }}</h2>
                    @if ($hasContact)
                        <p class="mt-1 text-bq-text-muted">Tim BookQu membalas {{ $contacts['hours'] !== '' ? $contacts['hours'] : 'pada jam kerja' }}.</p>
                        <div class="mt-4 grid gap-2">
                            @if ($contacts['whatsappUrl'])<x-ui.button variant="primary" icon="whatsapp" :href="$contacts['whatsappUrl']" target="_blank" rel="noopener">WhatsApp {{ $contacts['whatsapp'] }}</x-ui.button>@endif
                            @if ($contacts['email'])<x-ui.button :href="'mailto:'.$contacts['email']" class="break-all">{{ $contacts['email'] }}</x-ui.button>@endif
                        </div>
                    @endif
                    @if ($offersPlan)<p @class(['text-bq-text-muted', 'mt-3' => $hasContact, 'mt-1' => ! $hasContact])>Bantuan lewat WhatsApp tersedia mulai paket Basic+. <a href="{{ route('owner.subscription') }}" class="bq-link">Lihat paket</a></p>@endif
                </section>
            @endif
            @if ($guideUrl)
                <a href="{{ $guideUrl }}" class="flex items-center gap-3 rounded-bq-panel bg-bq-surface p-4 shadow-bq-card transition-colors hover:bg-bq-primary-light sm:p-5">
                    <span class="grid size-10 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary" aria-hidden="true"><x-owner.icon name="check" /></span>
                    <span class="min-w-0"><b class="block text-bq-ink">Panduan awal</b><span class="block text-bq-text-muted">Langkah menyiapkan bisnis, di Beranda</span></span>
                </a>
            @endif
        </aside>
        @endif
    </div>
</div>
@endsection
