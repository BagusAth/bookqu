{{-- Review of a completed reservation (BQ-216): the question comes first on the page, an answered one after it. --}}
@if ($booking->review)
    <section aria-labelledby="judul-ulasan" class="sf-card p-[18px] md:p-6">
        <h2 id="judul-ulasan" class="text-[17px] font-bold">Ulasan Anda</h2>
        <p class="sf-stars mt-2 flex items-center gap-1" aria-label="{{ $booking->review->rating }} dari 5 bintang">
            @foreach (range(1, 5) as $star)
                <span @if ($star <= $booking->review->rating) data-on @endif><x-customer.icon name="star" :size="22" class="fill-current" /></span>
            @endforeach
        </p>
        @if ($booking->review->komentar)
            <p class="mt-2 text-sm leading-[21px] [overflow-wrap:anywhere]">{{ $booking->review->komentar }}</p>
        @endif
        @if ($booking->review->balasan)
            <div class="mt-3 rounded-sf-card-small bg-sf-tint px-4 py-3">
                <p class="text-[13px] font-semibold">Tanggapan dari {{ $tenant->namabisnis }}</p>
                <p class="mt-1 text-sm [overflow-wrap:anywhere]">{{ $booking->review->balasan }}</p>
            </div>
        @endif
    </section>
@else
    <section aria-labelledby="judul-ulasan-baru" class="sf-card-raised mx-auto w-full max-w-[640px] overflow-hidden">
        <x-customer.service-picture :src="$ticket['picture']" :name="$ticket['service']" class="h-[120px] w-full md:h-40" />
        <form method="POST" action="{{ route('booking.manage.review', ['booking_code' => $booking->booking_code]) }}" class="p-5 text-center md:p-7"
            x-data="{ rating: {{ (int) old('rating', 0) }}, words: ['', 'Buruk', 'Kurang', 'Cukup', 'Bagus', 'Sangat bagus'] }">
            @csrf
            <h2 id="judul-ulasan-baru" class="text-[22px] font-bold leading-7 tracking-[-0.4px]">Bagaimana sesinya?</h2>
            <p class="sf-num mt-1 text-sm text-sf-muted [overflow-wrap:anywhere]">{{ $ticket['service'] }} · {{ $ticket['date'] }}</p>
            <fieldset class="mt-3">
                <legend class="sr-only">Berikan ulasan layanan</legend>
                <div class="sf-stars flex justify-center gap-1">
                    @foreach (range(1, 5) as $rating)
                        <label class="grid size-12 cursor-pointer place-items-center rounded-sf-control has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-sf-text" x-bind:data-on="rating >= {{ $rating }} ? '' : null">
                            <input type="radio" name="rating" value="{{ $rating }}" aria-label="{{ $rating }} bintang" required
                                @checked((int) old('rating') === $rating) x-model.number="rating" class="sr-only">
                            <x-customer.icon name="star" :size="36" class="fill-current" />
                        </label>
                    @endforeach
                </div>
                <p class="min-h-6 text-[15px] font-bold" aria-live="polite" x-text="words[rating]"></p>
                @error('rating')<p class="sf-field-error">{{ $message }}</p>@enderror
            </fieldset>
            <div class="mt-3 text-left">
                <x-customer.field name="komentar" label="Ceritakan pengalaman Anda (opsional)" multiline :rows="3" :value="old('komentar')" :error="$errors->first('komentar')" maxlength="1000" />
            </div>
            <button type="submit" class="sf-btn sf-btn-lg mt-3.5 w-full">Kirim ulasan</button>
        </form>
    </section>
@endif
