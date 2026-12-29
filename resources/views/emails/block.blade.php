{{-- One part of a letter; `App\Support\Letter` lists the types and their values. --}}
@switch($block['type'])
    @case('when')
        <table class="{{ $block['framed'] ? 'm-box' : '' }}" width="100%" role="presentation" cellpadding="0" cellspacing="0" style="margin-top:{{ $block['framed'] ? '8px' : '16px' }};{{ $block['framed'] ? 'border:2px solid '.$brand['action'].';border-radius:14px;border-collapse:separate;background:'.$brand['soft'].';' : '' }}"><tr>
            @foreach ([['Tanggal', $block['date'], $block['year']], ['Jam (WIB)', $block['start'], $block['end'] === null ? '' : 'sampai '.$block['end']]] as [$label, $value, $under])
                <td class="m-line" width="50%" valign="top" style="padding:{{ $block['framed'] ? '14px 16px' : ($loop->first ? '0 12px 0 0' : '0 0 0 16px') }};{{ $loop->first ? '' : 'border-left:1px solid #E9E7EF;' }}">
                    <span class="m-soft" style="{{ $soft }}font-size:13px;line-height:18px;">{{ $label }}</span><br>
                    <strong class="m-ink" style="color:#17151F;font-size:21px;line-height:28px;">{{ $value }}</strong><br>
                    <span class="m-soft" style="{{ $soft }}font-size:13px;line-height:18px;">{{ $under }}</span>
                </td>
            @endforeach
        </tr></table>
        @break
    @case('formerly')
        <table class="m-box" width="100%" role="presentation" cellpadding="0" cellspacing="0" bgcolor="#F6F6F8" style="margin-top:14px;border-radius:12px;"><tr><td class="m-soft" style="padding:12px 14px;{{ $soft }}font-size:15px;line-height:22px;text-decoration:line-through;">{{ $block['text'] }}</td></tr></table>
        @if ($block['arrow'])<p class="m-link" style="margin:8px 0 0;text-align:center;color:{{ $brand['ink'] }};font-size:20px;line-height:20px;">↓</p>@endif
        @break
    @case('facts')
        @if ($block['heading'])
            <p class="m-ink" style="margin:18px 0 0;color:#17151F;font-size:15px;line-height:22px;font-weight:bold;">{{ $block['heading'] }}</p>
        @endif
        <table width="100%" role="presentation" cellpadding="0" cellspacing="0" style="margin-top:{{ $block['heading'] ? '8px' : '16px' }};font-size:14px;line-height:20px;">
            @foreach ($block['rows'] as $label => $value)
                <tr>
                    <td class="m-soft m-line" valign="top" style="padding:8px 12px 8px 0;{{ $line.$soft }}">{{ $label }}</td>
                    <td class="m-ink m-line" valign="top" align="right" style="padding:8px 0;{{ $line }}color:#17151F;{{ mb_strlen($value) <= 24 ? 'white-space:nowrap;' : 'word-break:break-word;' }}"><strong>{{ $value }}</strong></td>
                </tr>
            @endforeach
        </table>
        @break
    @case('text')
        <p class="m-soft" style="margin:14px 0 0;{{ $soft }}font-size:15px;line-height:22px;">{{ $block['text'] }}@if ($block['link']) · <a href="{{ $block['link'][1] }}" class="m-link" style="color:{{ $brand['ink'] }};font-weight:bold;text-decoration:underline;">{{ $block['link'][0] }}</a>@endif</p>
        @break
    @case('note')
        <table class="m-box" width="100%" role="presentation" cellpadding="0" cellspacing="0" bgcolor="#F6F6F8" style="margin-top:14px;border-radius:12px;"><tr><td style="padding:12px 14px;">
            <span class="m-soft" style="{{ $soft }}font-size:13px;line-height:18px;">{{ $block['label'] }}</span><br>
            <strong class="m-ink" style="color:#17151F;font-size:15px;line-height:22px;">{{ $block['text'] }}</strong>
        </td></tr></table>
        @break
    @case('figure')
        @if ($block['over'])
            <p class="m-soft" style="margin:0;{{ $soft }}font-size:15px;line-height:22px;font-weight:bold;">{{ $block['over'] }}</p>
        @endif
        <p class="m-ink" style="margin:{{ $block['over'] ? '0' : '12px 0 0' }};color:#17151F;font-size:34px;line-height:42px;font-weight:bold;letter-spacing:-0.8px;">{{ $block['value'] }}</p>
        @if ($block['under'])
            <p class="m-soft" style="margin:0;{{ $soft }}font-size:15px;line-height:22px;">{{ $block['under'] }}</p>
        @endif
        @break
    @case('good')
        <table width="100%" role="presentation" cellpadding="0" cellspacing="0" bgcolor="#DDF0E6" style="margin-top:14px;border-radius:14px;"><tr><td style="padding:14px 16px;color:#15603C;font-size:15px;line-height:22px;">
            @if ($block['amount'])<strong style="font-size:22px;line-height:28px;">{{ $block['amount'] }}</strong><br>{{ $block['text'] }}@else<strong>{{ $block['text'] }}</strong>@endif
        </td></tr></table>
        @break
    @case('tiles')
        <table width="100%" role="presentation" cellpadding="0" cellspacing="0" style="margin-top:16px;"><tr>
            @foreach ($block['tiles'] as $tile)
                @if (! $loop->first)<td width="10" style="width:10px;"></td>@endif
                <td class="m-box" valign="top" bgcolor="{{ $brand['soft'] }}" style="padding:12px 14px;border-radius:14px;">
                    <strong class="m-ink" style="color:#17151F;font-size:24px;line-height:30px;">{{ $tile['value'] }}</strong><br>
                    <span class="m-soft" style="{{ $soft }}font-size:14px;line-height:20px;">{{ $tile['label'] }}</span>
                    @isset($tile['percent'])
                        @include('emails.meter', ['percent' => $tile['percent'], 'color' => $brand['action'], 'height' => 6])
                    @endisset
                </td>
            @endforeach
        </tr></table>
        @break
    @case('meter')
        @include('emails.meter', ['percent' => $block['percent'], 'color' => '#E79A1F', 'height' => 14])
        @break
    @case('stars')
        <p style="margin:14px 0 0;color:#B26B00;font-size:38px;line-height:46px;letter-spacing:8px;text-align:center;" aria-hidden="true">☆☆☆☆☆</p>
        @break
    @case('cut')
        <div class="m-line" style="margin-top:18px;border-top:2px dashed #D5D3DC;font-size:0;line-height:0;">&nbsp;</div>
        @break
@endswitch
