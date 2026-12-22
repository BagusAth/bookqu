@extends('errors.customer', [
    'code' => 429,
    'title' => 'Terlalu banyak percobaan',
    'description' => 'Tunggu beberapa saat, lalu coba lagi.',
])

@section('title', 'Terlalu banyak percobaan')
