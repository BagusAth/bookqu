{{-- One review as a quote: the stars, the words, who and for which service, then the reply or the field to write it. --}}
@php
    $formId = 'review-reply-'.$review['id'];
    $hasError = (string) old('reply_review') === (string) $review['id'] && $errors->has('balasan');
    $answered = $review['reply'] !== '';
    $isOpen = $hasError || (! $answered && $activeTab === 'belum' && $loop->first && ! $errors->any());
@endphp
<li class="bq-panel flex min-w-0 flex-col gap-4 p-4 sm:p-5" x-bind:data-writing="open || null" x-data="{ open: @js($isOpen), text: @js($hasError ? (string) old('balasan') : $review['reply']) }">
    <div class="grid grid-cols-[minmax(0,1fr)] gap-3">
        <div class="flex items-start gap-2">
            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                <x-ui.stars :value="$review['rating']" class="[&_svg]:size-5" />
                @if ($review['rating'] <= 2)<x-ui.badge tone="warning">Nilai rendah</x-ui.badge>@endif
                @if ($review['hidden'])<x-ui.badge tone="neutral">Disembunyikan</x-ui.badge>@endif
            </div>
            <x-ui.menu :id="'review-menu-'.$review['id']" :label="'Pilihan lain untuk ulasan '.$review['customer']" class="-my-2.5 -mr-2 ml-auto [&>.bq-btn]:text-bq-text-muted">
                @if ($review['bookingCode'] !== '')
                    <a role="menuitem" href="{{ $review['bookingUrl'] }}" title="{{ $review['bookingCode'] }}"
                        @if ($review['panelUrl']) x-on:click.prevent="$dispatch('open-booking-panel', { url: @js($review['panelUrl']), trigger: $el })" @endif>Lihat booking</a>
                @endif
                <form method="POST" action="{{ route('owner.reviews.toggle', ['id' => $review['id']]) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" role="menuitem" class="w-full cursor-pointer">{{ $review['hidden'] ? 'Tampilkan lagi' : 'Sembunyikan' }}</button>
                </form>
            </x-ui.menu>
        </div>
        @if ($review['comment'] !== '')
            <blockquote @class(['break-words whitespace-pre-line text-bq-ink', 'text-lg leading-7 font-semibold text-pretty' => mb_strlen($review['comment']) <= 240, 'text-bq-form font-medium' => mb_strlen($review['comment']) > 240])>“{{ $review['comment'] }}”</blockquote>
        @else
            <p class="text-bq-form text-bq-text-muted">Hanya memberi bintang, tanpa komentar.</p>
        @endif
        <div class="flex items-center gap-3">
            <x-ui.service-image :src="$review['picture']" class="size-11 rounded-bq-control" />
            <div class="min-w-0">
                <h2 class="truncate text-bq-body font-bold text-bq-ink" title="{{ $review['customer'] }}">{{ $review['customer'] }}</h2>
                <p class="truncate text-bq-small text-bq-text-muted" title="{{ $review['service'] }}">{{ $review['createdAt'] }}{{ $review['service'] !== '' ? ', '.$review['service'] : '' }}</p>
            </div>
        </div>
    </div>
    @if ($answered)
        <div x-show="!open" @if ($isOpen) x-cloak @endif class="mt-auto rounded-bq-panel rounded-tl-bq-tiny bg-bq-primary-light px-4 py-3">
            <div class="flex items-center justify-between gap-3">
                <p class="text-bq-small font-bold text-bq-ink">Balasan Anda{{ $review['repliedAt'] ? ', '.$review['repliedAt'] : '' }}</p>
                <button type="button" x-ref="reply" class="bq-link -my-3 inline-flex min-h-11 cursor-pointer items-center" aria-label="Ubah balasan untuk {{ $review['customer'] }}" x-on:click="open = true; $nextTick(() => $refs.text.focus())">Ubah</button>
            </div>
            <p class="break-words whitespace-pre-line text-bq-ink">{{ $review['reply'] }}</p>
        </div>
    @else
        <x-ui.button x-ref="reply" x-show="!open" :x-cloak="$isOpen" variant="soft" icon="edit" class="mt-auto self-start" x-on:click="open = true; $nextTick(() => $refs.text.focus())">Balas</x-ui.button>
    @endif
    <form id="{{ $formId }}" method="POST" action="{{ route('owner.reviews.reply', ['id' => $review['id']]) }}" x-show="open" @unless ($isOpen) x-cloak @endunless class="mt-auto grid grid-cols-[minmax(0,1fr)] gap-3 rounded-bq-panel rounded-tl-bq-tiny bg-bq-primary-light p-3 sm:p-4">
        @csrf
        <input type="hidden" name="reply_review" value="{{ $review['id'] }}">
        <div>
            <label for="{{ $formId }}-text" class="block font-bold text-bq-ink">{{ $answered ? 'Ubah balasan' : 'Balas' }} untuk {{ $review['customer'] }}</label>
            <p id="{{ $formId }}-hint" class="text-bq-small text-bq-text-muted">Balasan tampil di halaman pesanan pelanggan.</p>
        </div>
        <div role="group" aria-label="Mulai dari kalimat ini" class="flex flex-wrap gap-2">
            @foreach ($suggestions[$review['tone']] as $index => $sentence)
                <button type="button" class="bq-chip" title="{{ $sentence }}" x-bind:class="{ 'bq-chip-on': text === @js($sentence) }" x-bind:aria-pressed="text === @js($sentence)" x-on:click="text = @js($sentence); $refs.text.focus()">{{ \App\Actions\Review\GetReviewsPage::SUGGESTION_LABELS[$review['tone']][$index] }}</button>
            @endforeach
        </div>
        <x-ui.textarea :id="$formId.'-text'" x-ref="text" x-model="text" name="balasan" rows="3" required :maxlength="\App\Actions\Review\ReplyToReview::MAX_LENGTH" :aria-invalid="$hasError ? 'true' : 'false'" :aria-describedby="$formId.'-hint'" placeholder="Tulis balasan, atau mulai dari kalimat di atas" class="field-sizing-content border-transparent shadow-bq-card">{{ $hasError ? old('balasan') : $review['reply'] }}</x-ui.textarea>
        @if ($hasError)<p class="text-bq-danger" role="alert">{{ $errors->first('balasan') }}</p>@endif
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button type="submit" variant="primary">{{ $answered ? 'Simpan balasan' : 'Kirim balasan' }}</x-ui.button>
            <x-ui.button variant="ghost" class="hover:bg-bq-surface" x-on:click="open = false; $nextTick(() => $refs.reply.focus())">Batal</x-ui.button>
            <span class="bq-num ml-auto text-bq-small text-bq-text-muted" x-text="text.length + ' dari {{ number_format(\App\Actions\Review\ReplyToReview::MAX_LENGTH, 0, ',', '.') }} huruf'"></span>
        </div>
    </form>
</li>
