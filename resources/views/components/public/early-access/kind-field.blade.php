{{--
    The kind of business: one press for the common kinds, own words behind "Lainnya". The buttons write into the text
    input, which is all there is without JavaScript.
--}}
@php
    $kinds = ['court' => 'Lapangan', 'studio' => 'Studio', 'barber' => 'Barbershop', 'class' => 'Kelas', 'clinic' => 'Klinik', 'other' => 'Lainnya'];
    $value = (string) old('business_type');
    $ownWords = $value !== '' && ! in_array(mb_strtolower($value), array_map('mb_strtolower', $kinds), true);
    $error = $errors->first('business_type');
@endphp

<div class="grid min-w-0 content-start gap-1.5">
    <p id="early-access-kind" class="text-bq-body font-semibold">Jenis usaha</p>
    <div x-ref="kinds" role="group" aria-labelledby="early-access-kind" aria-describedby="early-access-business-type-error" class="lp-early-kinds">
        @foreach ($kinds as $key => $label)
            <button type="button" x-on:click="choose('{{ $key }}')" aria-pressed="false" x-bind:aria-pressed="(choice === '{{ $key }}').toString()"
                class="min-h-11 cursor-pointer rounded-bq-control border border-bq-disabled bg-bq-surface px-1 text-bq-body font-semibold transition-colors hover:bg-bq-primary-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-bq-primary aria-pressed:border-transparent aria-pressed:bq-selected">{{ $label }}</button>
        @endforeach
    </div>
    <input id="early-access-business-type" name="business_type" type="text" value="{{ $value }}" required minlength="2" maxlength="100"
        aria-labelledby="early-access-kind" aria-describedby="early-access-business-type-error" placeholder="Tulis jenis usaha Anda" data-missing="Pilih atau tulis jenis usaha Anda."
        @if ($error) aria-invalid="true" @endif x-bind:aria-invalid="errors.business_type ? 'true' : null"
        x-on:input="$store.business.describe($el.value)"
        @if ($ownWords) data-on @endif x-bind:data-on="choice === 'other' ? '' : null" class="lp-early-own-kind bq-input min-h-12 w-full text-base!">
    <p id="early-access-business-type-error" class="text-bq-body font-semibold text-bq-danger empty:hidden" x-text="errors.business_type">{{ $error }}</p>
</div>
