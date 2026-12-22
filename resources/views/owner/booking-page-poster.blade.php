<!DOCTYPE html>
<html lang="id">
{{--
    Printable poster (BQ-142, FR-PUBLIC-006, AC-HBK-02): the business's picture and colour, its name, the QR code of the
    current booking link, and the link itself. A standalone page so the browser prints only the poster.
    The QR SVG is generated on the server from the link by BuildBookingQr; it carries no user markup.
--}}
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Poster booking {{ $tenant->namabisnis }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px 16px 48px; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: #1D1638; background: #F4F3F8; }
        .actions { display: flex; justify-content: space-between; gap: 12px; max-width: 640px; margin: 0 auto 20px; }
        .actions > * { display: inline-flex; align-items: center; min-height: 44px; padding: 0 18px; border-radius: 12px; border: 1px solid #DAD6E8; background: #fff; color: #1D1638; font: inherit; font-weight: 600; font-size: 15px; text-decoration: none; cursor: pointer; }
        .actions button { border-color: #382186; background: #382186; color: #fff; }
        .actions > *:focus-visible { outline: 2px solid #382186; outline-offset: 2px; }
        .poster { max-width: 640px; min-height: 905px; margin: 0 auto; padding-bottom: 40px; background: #fff; text-align: center; box-shadow: 0 16px 40px rgb(29 22 56 / .18); print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .picture { display: block; width: 100%; height: 340px; object-fit: cover; background: {{ $color }}; }
        .qr { position: relative; width: 340px; max-width: 78%; margin: -90px auto 0; padding: 20px; border-radius: 28px; background: #fff; box-shadow: 0 8px 28px rgb(29 22 56 / .14); }
        .qr svg { display: block; width: 100%; height: auto; }
        h1 { margin: 36px 32px 8px; font-size: 42px; line-height: 1.15; letter-spacing: -.02em; overflow-wrap: anywhere; text-wrap: balance; }
        .poster p { margin: 0 32px; font-size: 22px; }
        .poster .link { display: inline-block; margin: 24px 32px 0; padding: 12px 24px; border-radius: 14px; background: {{ $color }}; color: {{ $onColor }}; font-size: 18px; font-weight: 600; overflow-wrap: anywhere; }
        @media (max-width: 560px) { .poster { min-height: 0; } .picture { height: 200px; } h1 { font-size: 30px; } .poster p { font-size: 18px; } .poster .link { font-size: 15px; } }
        @media print { body { padding: 0; background: #fff; } .actions { display: none; } .poster { max-width: none; min-height: 0; padding: 0; box-shadow: none; } .picture { height: 105mm; } .qr { width: 100mm; margin-top: -28mm; box-shadow: none; } h1 { font-size: 46pt; } .poster p { font-size: 20pt; } .poster .link { font-size: 16pt; } }
    </style>
</head>
<body>
    <nav class="actions" aria-label="Poster"><a href="{{ route('owner.booking-page') }}">Kembali</a><button type="button" onclick="window.print()">Cetak poster</button></nav>
    <main class="poster">
        <img class="picture" src="{{ $picture }}" alt="">
        <div class="qr" role="img" aria-label="Kode QR untuk {{ $link }}">{!! $qrSvg !!}</div>
        <h1>{{ $tenant->namabisnis }}</h1>
        <p>Pindai, pilih jam, lalu bayar.</p>
        <span class="link">{{ $link }}</span>
    </main>
</body>
</html>
