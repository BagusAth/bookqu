{{-- The week with equal days grouped. --}}
<dl class="{{ $class ?? 'table' }}">
    @foreach ($landing['hours']['groups'] as $group)
        <div @class(['today' => $group['today']])><dt>{{ $group['days'] }}</dt><dd>{{ $group['label'] }}</dd></div>
    @endforeach
</dl>
