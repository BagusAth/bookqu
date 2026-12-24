<!DOCTYPE html>
<html lang="id">
{{--
    Printable poster (BQ-142, FR-PUBLIC-006, AC-HBK-02): what to do, the QR code of the current booking link beside a
    picture of the business, the three steps, and the link. A standalone page so the browser prints only the poster.
    Every size is a multiple of --u (1/640 of the poster's width), so the screen, the phone and A4 paper show the same sheet.
    The QR SVG is generated on the server from the link by BuildBookingQr; it carries no user markup.
--}}
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Poster booking {{ $tenant->namabisnis }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        :root { --u: min(1px, calc((100vw - 32px) / 640)); --brand: {{ $color }}; --on-brand: {{ $onColor }}; --tint: {{ $tint }}; --brand-text: {{ $brandText }}; }
        body { padding: 24px 16px 48px; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: #1B1740; background: #F6F6FB; }
        .actions { display: flex; justify-content: space-between; gap: 12px; max-width: 640px; margin: 0 auto 20px; }
        .actions > * { display: inline-flex; align-items: center; min-height: 44px; padding: 0 18px; border-radius: 12px; border: 1px solid #C4C2DA; background: #fff; color: #1B1740; font: inherit; font-weight: 700; font-size: 14px; text-decoration: none; cursor: pointer; }
        .actions button { border-color: #5746D9; background: #5746D9; color: #fff; }
        .actions > *:focus-visible { outline: 2px solid #5746D9; outline-offset: 2px; }
        .poster { display: flex; flex-direction: column; width: calc(640 * var(--u)); height: calc(905 * var(--u)); margin: 0 auto; overflow: hidden; background: #fff; box-shadow: 0 16px 40px rgb(27 23 64 / .18); print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .top { padding: calc(48 * var(--u)) calc(48 * var(--u)) 0; }
        .name { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 2; font-size: calc(24 * var(--u)); line-height: 1.25; font-weight: 700; color: var(--brand-text); overflow-wrap: anywhere; }
        h1 { margin-top: calc(10 * var(--u)); font-size: calc(92 * var(--u)); line-height: .98; font-weight: 800; letter-spacing: -.045em; }
        .scan { display: grid; flex: 1; grid-template-columns: calc(300 * var(--u)) minmax(0, 1fr); min-height: 0; margin: calc(34 * var(--u)) 0 0 calc(48 * var(--u)); }
        .qr { z-index: 1; align-self: center; padding: calc(20 * var(--u)); border: calc(8 * var(--u)) solid var(--brand); border-radius: calc(32 * var(--u)); background: #fff; }
        .qr svg { display: block; width: 100%; height: auto; }
        .picture { width: calc(100% + 40 * var(--u)); height: 100%; min-height: 0; margin-left: calc(-40 * var(--u)); border-radius: calc(36 * var(--u)) 0 0 calc(36 * var(--u)); object-fit: cover; background: var(--tint); }
        ol { display: grid; grid-template-columns: repeat(3, 1fr); gap: calc(16 * var(--u)); padding: calc(32 * var(--u)) calc(48 * var(--u)); list-style: none; }
        li { display: flex; align-items: center; gap: calc(12 * var(--u)); font-size: calc(21 * var(--u)); font-weight: 700; }
        li b { display: grid; flex: none; place-items: center; width: calc(44 * var(--u)); height: calc(44 * var(--u)); border-radius: 50%; background: var(--tint); color: var(--brand-text); }
        .link { padding: calc(26 * var(--u)) calc(48 * var(--u)); background: var(--brand); color: var(--on-brand); font-size: calc({{ mb_strlen($link) > 44 ? 20 : 27 }} * var(--u)); line-height: 1.3; font-weight: 700; overflow-wrap: anywhere; }
        .link small { display: block; font-size: calc(17 * var(--u)); font-weight: 500; }
        @media print { :root { --u: calc(210mm / 640); } body { padding: 0; background: #fff; } .actions { display: none; } .poster { height: 296.5mm; box-shadow: none; } }
    </style>
</head>
<body>
    <nav class="actions" aria-label="Poster"><a href="{{ route('owner.booking-page') }}">Kembali</a><button type="button" onclick="window.print()">Cetak poster</button></nav>
    <main class="poster">
        <div class="top">
            <p class="name">{{ $tenant->namabisnis }}</p>
            <h1>Booking<br>di sini</h1>
        </div>
        <div class="scan">
            <div class="qr" role="img" aria-label="Kode QR untuk {{ $link }}">{!! $qrSvg !!}</div>
            <img class="picture" src="{{ $picture }}" alt="">
        </div>
        <ol><li><b>1</b>Pindai kode</li><li><b>2</b>Pilih jam</li><li><b>3</b>Bayar</li></ol>
        <p class="link"><small>Atau buka</small>{!! str_replace('/', '/<wbr>', e((string) preg_replace('#^https?://#', '', $link))) !!}</p>
    </main>
</body>
</html>
