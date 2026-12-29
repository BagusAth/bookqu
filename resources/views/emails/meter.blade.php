@php($filled = max(0, min(100, (int) round($percent))))
<table width="100%" role="presentation" cellpadding="0" cellspacing="0" style="margin-top:{{ $height > 8 ? 14 : 6 }}px;"><tr>
    @if ($filled > 0)
        <td width="{{ $filled }}%" height="{{ $height }}" bgcolor="{{ $color }}" style="height:{{ $height }}px;border-radius:{{ $height }}px;font-size:0;line-height:0;">&nbsp;</td>
    @endif
    @if ($filled < 100)
        <td height="{{ $height }}" bgcolor="{{ $brand['softStrong'] }}" style="height:{{ $height }}px;border-radius:{{ $height }}px;font-size:0;line-height:0;">&nbsp;</td>
    @endif
</tr></table>
