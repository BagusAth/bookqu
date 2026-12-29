{{--
    Every email of BookQu (App\Support\Letter). Tables and inline styles, because mail programs drop the rest; the
    style block only adds the dark colours. The head of the card is a row on
    the coloured band, so it overlaps without a gradient or a negative margin.
--}}
@php
    $brand = $letter['brand'];
    $tones = ['success' => ['#DDF0E6', '#15603C'], 'warning' => ['#FFF1D6', '#7A4B00'], 'danger' => ['#FCE8E8', '#9B1C1C'], 'brand' => [$brand['softStrong'], $brand['ink']]];
    $line = 'border-top:1px solid #E9E7EF;';
    $soft = 'color:#5E5A68;';
    $blocks = $letter['blocks'];
    $first = $letter['title'] === '' ? array_shift($blocks) : null;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>{{ $letter['subject'] }}</title>
    <style>
        @media (prefers-color-scheme: dark) {
            .m-page { background: #121118 !important; }
            .m-band { background: {{ $brand['bandDark'] }} !important; }
            .m-card { background: #1D1B26 !important; }
            .m-ink { color: #F3F1FA !important; }
            .m-soft { color: #B8B3C6 !important; }
            .m-line { border-color: #383547 !important; }
            .m-box { background: #292637 !important; border-color: #6F66A8 !important; }
            .m-link { color: #C3BBFF !important; }
        }
    </style>
</head>
<body class="m-page" style="margin:0;padding:0;background:#F6F6F8;color:#17151F;font-family:'Plus Jakarta Sans',Arial,Helvetica,sans-serif;">
<div style="display:none;max-height:0;overflow:hidden;">{{ $letter['preheader'] }}{!! str_repeat('&#8199;&#847;', 40) !!}</div>
<table class="m-page" width="100%" role="presentation" cellpadding="0" cellspacing="0" bgcolor="#F6F6F8">
    <tr><td class="m-band" align="center" bgcolor="{{ $brand['band'] }}" style="padding:16px 14px;">
        <!--[if mso]><table width="560" role="presentation" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
        <table width="100%" role="presentation" cellpadding="0" cellspacing="0" style="max-width:560px;">
            <tr>
                @if ($brand['logo'])
                    <td width="40" height="40" bgcolor="#FFFFFF" align="center" valign="middle" style="width:40px;height:40px;border-radius:12px;">
                        <img src="{{ $brand['logo'] }}" alt="" width="{{ $brand['name'] === 'BookQu' ? 28 : 40 }}" style="display:block;border:0;{{ $brand['name'] === 'BookQu' ? '' : 'height:40px;object-fit:cover;border-radius:12px;' }}">
                    </td>
                @else
                    <td width="40" height="40" bgcolor="{{ $brand['tile'] }}" align="center" valign="middle" style="width:40px;height:40px;border-radius:12px;color:{{ $brand['onTile'] }};font-size:15px;font-weight:bold;">{{ $brand['initials'] }}</td>
                @endif
                <td class="m-ink" style="padding-left:12px;color:#17151F;font-size:15px;line-height:21px;font-weight:bold;">{{ $brand['name'] }}</td>
            </tr>
        </table>
        <!--[if mso]></td></tr></table><![endif]-->
    </td></tr>
    {{-- The head of the card lies on the band, the rest on the page. --}}
    <tr><td class="m-band" align="center" bgcolor="{{ $brand['band'] }}" style="padding:0 14px;">
        <!--[if mso]><table width="560" role="presentation" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
        <table class="m-card" width="100%" role="presentation" cellpadding="0" cellspacing="0" bgcolor="#FFFFFF" style="width:100%;max-width:560px;border-radius:22px 22px 0 0;border-collapse:separate;overflow:hidden;">
            @if ($letter['picture'])
                {!! $letter['drawing'] ? '' : '<!--[if !mso]><!-->' !!}
                <tr><td bgcolor="{{ $brand['softStrong'] }}" style="font-size:0;line-height:0;border-radius:22px 22px 0 0;overflow:hidden;">
                    <img src="{{ $letter['picture'] }}" alt="" width="560" style="display:block;width:100%;height:auto;{{ $letter['drawing'] ? '' : 'height:170px;object-fit:cover;' }}border:0;border-radius:22px 22px 0 0;">
                </td></tr>
                {!! $letter['drawing'] ? '' : '<!--<![endif]-->' !!}
            @else
                <tr><td style="padding:20px 20px 0;">
                    @include('emails.heading')
                </td></tr>
            @endif
        </table>
        <!--[if mso]></td></tr></table><![endif]-->
    </td></tr>
    <tr><td align="center" style="padding:0 14px;">
        <!--[if mso]><table width="560" role="presentation" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
        <table class="m-card" width="100%" role="presentation" cellpadding="0" cellspacing="0" bgcolor="#FFFFFF" style="width:100%;max-width:560px;border-radius:0 0 22px 22px;border-collapse:separate;overflow:hidden;">
            <tr><td style="padding:{{ $letter['picture'] ? '20px' : '0' }} 20px 22px;">
                @if ($letter['picture'])
                    @include('emails.heading')
                @endif
                @foreach ($blocks as $block)
                    @include('emails.block')
                @endforeach

                @if ($letter['action'])
                    <table width="100%" role="presentation" cellpadding="0" cellspacing="0" style="margin-top:18px;"><tr><td align="center" bgcolor="{{ $brand['action'] }}" style="border-radius:14px;">
                        <a href="{{ $letter['action']['url'] }}" style="display:block;padding:15px 16px;border-radius:14px;color:{{ $brand['onAction'] }};font-size:16px;line-height:22px;font-weight:bold;text-decoration:none;">{{ $letter['action']['label'] }}</a>
                    </td></tr></table>
                @endif
                @if ($letter['more'] !== [])
                    <table width="100%" role="presentation" cellpadding="0" cellspacing="0" style="margin-top:10px;"><tr>
                        @foreach ($letter['more'] as $button)
                            @if (! $loop->first)<td width="10" style="width:10px;"></td>@endif
                            <td class="m-line" align="center" style="border:1.5px solid #D5D3DC;border-radius:14px;">
                                <a href="{{ $button['url'] }}" class="m-ink" style="display:block;padding:12px 8px;color:#17151F;font-size:14px;line-height:20px;font-weight:bold;text-decoration:none;">{{ $button['label'] }}</a>
                            </td>
                        @endforeach
                    </tr></table>
                @endif
                @if ($letter['small'])
                    <p class="m-soft" style="margin:12px 0 0;{{ $soft }}font-size:13px;line-height:19px;text-align:center;">{{ $letter['small'] }}</p>
                @endif
            </td></tr>
        </table>
        <!--[if mso]></td></tr></table><![endif]-->
    </td></tr>
    <tr><td class="m-soft" align="center" style="padding:16px 24px 24px;{{ $soft }}font-size:13px;line-height:19px;">
        @if ($letter['fallback'] && $letter['action'])
            Tombol tidak bisa ditekan? Buka link ini:<br>
            <a href="{{ $letter['action']['url'] }}" class="m-soft" style="{{ $soft }}text-decoration:underline;word-break:break-all;">{{ $letter['action']['url'] }}</a><br><br>
        @endif
        @foreach ($letter['footer'] as $footerLine)
            {{ $footerLine }}@if (! $loop->last)<br>@endif
        @endforeach
        @if ($letter['footerLink'])
            <br><a href="{{ $letter['footerLink']['url'] }}" class="m-soft" style="{{ $soft }}text-decoration:underline;">{{ $letter['footerLink']['label'] }}</a>
        @endif
    </td></tr>
</table>
</body>
</html>
