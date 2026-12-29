@extends('customer.layouts.booking-shell')

@section('title', 'Ajukan pengembalian')
@section('immersive', true)
@section('bottom_bar', true)

@section('content')
    @include('customer.booking.partials.payment.brand-header', ['title' => 'Ajukan pengembalian', 'backUrl' => $manageUrl, 'backLabel' => 'Kembali ke reservasi', 'width' => 'max-w-[1000px]'])

    <form method="POST" action="{{ route('booking.manage.cancel', ['booking_code' => $booking->booking_code]) }}"
        x-data="{ sending: false }" x-on:submit="sending ? $event.preventDefault() : sending = true" x-on:booking-reset-submitting.window="sending = false"
        class="sf-lift mx-auto grid max-w-[1000px] gap-3.5 px-4 md:grid-cols-[minmax(0,1fr)_300px] md:items-start md:gap-5 md:px-8 lg:px-14">
        @csrf
        <div class="grid min-w-0 gap-3.5">
            <x-customer.order-line class="sf-card-raised p-3.5 md:p-[18px]" :service="$ticket['service']" :image="$ticket['picture']" :lines="[$ticket['date'].' '.$ticket['year'].' · '.$ticket['time'], 'Dibayar '.$paidLabel]" />

            <fieldset class="sf-card min-w-0 p-[18px] md:p-6">
                <legend class="float-left mb-3 w-full text-lg font-bold tracking-[-0.3px]">Mengapa dibatalkan?</legend>
                <div class="clear-both flex flex-wrap gap-2">
                    @foreach (['Tidak bisa datang', 'Salah jadwal', 'Sakit', 'Lainnya'] as $reason)
                        <label class="sf-chip sf-choice cursor-pointer"><input type="radio" name="reason" value="{{ $reason }}" class="sr-only" required data-needed="Pilih satu alasan." data-reason="reason-error" @checked(old('reason') === $reason)>{{ $reason }}</label>
                    @endforeach
                </div>
                <p id="reason-error" role="alert" @if ($errors->has('reason')) class="sf-field-error" @else hidden @endif>{{ $errors->first('reason') }}</p>
                <div class="mt-3"><x-customer.field name="detail" label="Ceritakan sedikit (opsional)" multiline :value="old('detail')" :error="$errors->first('detail')" maxlength="400" /></div>
            </fieldset>

            <section aria-labelledby="judul-rekening" class="sf-card p-[18px] md:p-6">
                <h2 id="judul-rekening" class="text-lg font-bold tracking-[-0.3px]">Rekening tujuan</h2>
                <div class="mt-3.5 grid gap-3">@include('customer.manage.partials.account-fields')</div>
                <p class="mt-3 text-[13px] text-sf-muted">Hanya dipakai BookQu untuk transfer ini.</p>
            </section>
        </div>

        <div class="grid gap-3.5 md:sticky md:top-6">
            <div class="sf-card px-3 py-5">
                <x-customer.way label="Yang terjadi setelah ini" :steps="[
                    ['label' => 'Anda kirim', 'at' => 'sekarang', 'state' => 'due', 'icon' => 'arrow-right'],
                    ['label' => 'Bisnis menjawab', 'at' => 'lewat email', 'state' => 'next', 'icon' => 'mail'],
                    ['label' => 'BookQu transfer', 'at' => 'bila disetujui', 'state' => 'next', 'icon' => 'cash'],
                ]" />
                <p class="mx-2 mt-4 text-center text-[13px] text-sf-muted">Reservasi tetap berlaku sampai bisnis menyetujui.</p>
            </div>
            <button type="submit" class="sf-btn sf-btn-lg hidden w-full md:inline-flex" x-bind:disabled="sending">Kirim pengajuan</button>
        </div>

        <x-customer.bottom-bar class="md:hidden" aria-label="Kirim pengajuan">
            <button type="submit" class="sf-btn sf-btn-lg w-full" x-bind:disabled="sending">Kirim pengajuan</button>
        </x-customer.bottom-bar>
    </form>
@endsection
