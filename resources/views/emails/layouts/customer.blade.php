@php
    // The state reads at a glance: a coloured label with its word, above the title.
    [$stateLabel, $stateBg, $stateInk] = match (trim($__env->yieldContent('state'))) {
        'cancelled' => ['Dibatalkan', '#FCE7EA', '#B0163F'],
        'moved' => ['Jadwal baru', '#FFF3DC', '#855000'],
        'reminder' => ['Besok', '#FFF3DC', '#855000'],
        default => ['Terkonfirmasi', '#DDF2EC', '#0B6E63'],
    };
    $isCancelled = trim($__env->yieldContent('state')) === 'cancelled';
    // A reminder may list only part of what was paid, so it shows no total.
    $showsTotal = trim($__env->yieldContent('state')) !== 'reminder';
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ $businessName }}</title>
</head>
<body style="margin:0;padding:0;background:#F6F6FB;color:#1B1740;font-family:Arial,Helvetica,sans-serif;">
<table width="100%" role="presentation" cellpadding="0" cellspacing="0" bgcolor="#F6F6FB">
    <tr><td align="center" style="padding:16px 8px;">
        <!--[if mso]><table width="600" role="presentation" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
        <table width="100%" role="presentation" cellpadding="0" cellspacing="0" bgcolor="#FFFFFF"
            style="width:100%;max-width:600px;border:1px solid #E2E1EE;border-radius:18px;border-collapse:separate;overflow:hidden;">
            <tr><td bgcolor="{{ $brandColor }}" style="padding:22px 20px;color:{{ $brandText }};font-size:17px;line-height:24px;font-weight:bold;">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="" width="44" height="44" style="display:block;margin:0 0 10px;border-radius:12px;">
                @endif
                {{ $businessName }}
            </td></tr>
            <tr><td style="padding:24px 20px;">
                <p style="margin:0 0 12px;"><span style="display:inline-block;padding:5px 12px;border-radius:8px;background:{{ $stateBg }};color:{{ $stateInk }};font-size:13px;line-height:18px;font-weight:bold;">{{ $stateLabel }}</span></p>
                <h1 style="margin:0 0 12px;font-size:24px;line-height:30px;">@yield('title')</h1>
                <p style="margin:0 0 16px;font-size:15px;line-height:22px;">Halo, {{ $customerName }}.</p>
                <p style="margin:0 0 16px;font-size:15px;line-height:22px;">@yield('message')</p>

                @if ($reference)
                    <p style="margin:0 0 12px;font-size:14px;line-height:20px;">{{ $referenceLabel }} <strong>{{ $reference }}</strong></p>
                @endif
                @hasSection('previous')
                    @yield('previous')
                @endif

                <table width="100%" role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:21px;">
                    @foreach ($sessions as $session)
                        <tr><td style="padding:10px 0;border-top:1px solid #E2E1EE;">
                            <strong>{{ $session['service'] }}</strong><br>
                            @if ($session['staff'])
                                Staf: {{ $session['staff'] }}<br>
                            @endif
                            <span style="display:inline-block;margin-top:4px;font-size:17px;line-height:25px;font-weight:bold;{{ $isCancelled ? 'color:#5D5A78;text-decoration:line-through;' : '' }}">{{ $session['date'] }}<br>{{ $session['time'] }}</span>
                        </td></tr>
                    @endforeach
                    @if ($showsTotal)
                    <tr><td style="padding:10px 0;border-top:1px solid #E2E1EE;">
                        Total <strong>{{ $totalLabel }}</strong>
                        @if ($paymentMethod)
                            <br>Metode pembayaran {{ $paymentMethod }}
                        @endif
                    </td></tr>
                    @endif
                </table>

                @yield('extra')
                @if ($address !== '')
                    <p style="margin:12px 0;font-size:14px;line-height:21px;">{{ $address }}<br>
                        <a href="{{ $mapUrl }}" style="color:#1B1740;text-decoration:underline;">Petunjuk arah</a>
                    </p>
                @endif

                @if ($actionUrl)
                    <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:16px;">
                        <tr><td bgcolor="{{ $buttonColor }}" style="padding:14px 22px;border-radius:12px;">
                            <a href="{{ $actionUrl }}" style="display:inline-block;color:{{ $buttonText }};font-size:15px;line-height:22px;font-weight:bold;text-decoration:none;">{{ $actionLabel }}</a>
                        </td></tr>
                    </table>
                @endif
            </td></tr>
            <tr><td bgcolor="#F6F6FB" style="padding:16px 20px;border-top:1px solid #E2E1EE;color:#5E5A68;font-size:13px;line-height:19px;">
                Dikirim atas nama {{ $businessName }} · Didukung oleh BookQu
            </td></tr>
        </table>
        <!--[if mso]></td></tr></table><![endif]-->
    </td></tr>
</table>
</body>
</html>
