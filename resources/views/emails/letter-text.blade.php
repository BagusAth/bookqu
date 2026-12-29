@php
    // Plain text is not HTML: the values are printed as they are.
    $lines = [$letter['brand']['name'], '', $letter['pill']['label'] ?? null, $letter['title'] ?: null, $letter['text']];
    foreach ($letter['blocks'] as $block) {
        array_push($lines, ...match ($block['type']) {
            'when' => ['', $block['date'].' '.$block['year'].', '.$block['start'].($block['end'] === null ? '' : ' – '.$block['end']).' WIB'],
            'formerly' => ['', ($block['arrow'] ? 'Sebelumnya: ' : '').$block['text']],
            'facts' => ['', $block['heading'], ...array_map(fn ($label, $value) => $label.': '.$value, array_keys($block['rows']), $block['rows'])],
            'text' => ['', $block['text'], $block['link'] ? $block['link'][0].': '.$block['link'][1] : null],
            'note' => ['', $block['label'].': '.$block['text']],
            'figure' => ['', implode(' ', array_filter([$block['over'], $block['value'], $block['under']]))],
            'good' => ['', trim($block['amount'].' '.$block['text'])],
            'tiles' => ['', ...array_map(fn ($tile) => $tile['value'].' '.$tile['label'], $block['tiles'])],
            default => [],
        });
    }
    foreach (array_filter([$letter['action'], ...$letter['more']]) as $button) {
        array_push($lines, '', $button['label'].':', $button['url']);
    }
    array_push($lines, '', $letter['small'], '', ...$letter['footer']);
    if ($letter['footerLink']) {
        $lines[] = $letter['footerLink']['label'].': '.$letter['footerLink']['url'];
    }
@endphp
{!! implode("\n", array_filter($lines, fn ($line) => $line !== null)) !!}
