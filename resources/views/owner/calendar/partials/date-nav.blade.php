<x-ui.date-nav :label="$dateLabel"
    :previous="route('owner.calendar', ['view' => $view, 'date' => $previous->toDateString()] + $filters)"
    :today="route('owner.calendar', ['view' => $view, 'date' => $today] + $filters)"
    :next="route('owner.calendar', ['view' => $view, 'date' => $next->toDateString()] + $filters)" />
