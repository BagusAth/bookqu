@extends('layouts.owner-layout')

@section('title', 'Catat booking')

{{-- Catat booking: a page of its own, so the calendar or list behind it is never covered (Variation 4). --}}

@php
    $fromCalendar = ($prefill['dari'] ?? null) === 'kalender';
    $backUrl = $fromCalendar ? route('owner.calendar', array_filter(['date' => $prefill['tanggal'] ?? null])) : route('owner.bookings');
@endphp

@section('content')
<div class="mx-auto grid max-w-5xl grid-cols-[minmax(0,1fr)] gap-5">
    <x-owner.page-header lift title="Catat booking" purpose="Untuk pelanggan yang datang atau menelepon. Langsung terkonfirmasi."
        :back="$backUrl" :back-label="$fromCalendar ? 'Kalender' : 'Booking'" />
    <x-owner.walkin-form :slots-url="route('owner.bookings.walkin-slots')" :search-url="route('owner.search')" :prefill="$prefill" :back-url="$backUrl" id-prefix="walkin" />
</div>
@endsection
