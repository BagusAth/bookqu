{{-- What the letter is about: state, title and one sentence; a letter without a title opens with its figure. --}}
@if ($letter['pill'])
    <span style="display:inline-block;padding:6px 12px;border-radius:8px;background:{{ $tones[$letter['pill']['tone']][0] }};color:{{ $tones[$letter['pill']['tone']][1] }};font-size:13px;line-height:18px;font-weight:bold;">{{ $letter['pill']['label'] }}</span>
@endif
@if ($letter['badge'])
    <table role="presentation" cellpadding="0" cellspacing="0"><tr><td width="64" height="64" bgcolor="{{ $brand['tile'] }}" align="center" style="width:64px;height:64px;border-radius:18px;color:{{ $brand['onTile'] }};font-size:22px;font-weight:bold;">{{ $letter['badge'] }}</td></tr></table>
@endif
@if ($letter['title'] !== '')
    <h1 class="m-ink" style="margin:{{ $letter['pill'] || $letter['badge'] ? '12px' : '0' }} 0 0;color:#17151F;font-size:24px;line-height:30px;font-weight:bold;letter-spacing:-0.3px;">{{ $letter['title'] }}</h1>
@endif
@if ($letter['text'])
    <p class="m-soft" style="margin:4px 0 0;{{ $soft }}font-size:15px;line-height:22px;">{{ $letter['text'] }}</p>
@endif
@if ($first)
    @include('emails.block', ['block' => $first])
@endif
