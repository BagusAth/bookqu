@extends('emails.layouts.customer')

@section('state', 'reminder')
@section('title', 'Sampai jumpa besok')
@section('message')
    Kami mengingatkan reservasi Anda di {{ $businessName }} besok.
@endsection

@section('extra')
    @if ($businessPhone !== '' || $businessEmail !== '')
        <p style="margin:12px 0;font-size:14px;line-height:21px;">
            Ada pertanyaan? Hubungi {{ $businessName }}:
            @if ($businessPhone !== '')
                <br>Nomor HP <strong>{{ $businessPhone }}</strong>
            @endif
            @if ($businessEmail !== '')
                <br>Email <strong>{{ $businessEmail }}</strong>
            @endif
        </p>
    @endif
@endsection
