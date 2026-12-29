{{-- One service at one hour of the board. `column` is the hour as an Alpine expression; `index` and `row` come from the loop around it. --}}
@props(['column', 'phone' => false])

<button type="button" x-on:click="openCell(index, {{ $column }})" x-bind:data-part="`cell-${index}-${ {{ $column }} }`" x-bind:data-state="cellState(index, {{ $column }})" x-bind:disabled="{{ $column }} < 2 && at(index, {{ $column }}).length === 0"
    x-bind:aria-label="`${hour}, ${row}, ${cellText(index, {{ $column }})}`" @if ($phone) x-show="at(index, {{ $column }}).length > 0 || {{ $column }} > 1" @endif {{ $attributes->class(['lp-demo-cell', 'lp-own-wide' => $phone]) }}>
    @if ($phone)
        <img x-bind:src="pictureOf(index)" alt="" class="lp-own-pic" x-show="at(index, {{ $column }}).length > 0"><span class="min-w-0"><b class="block truncate" x-text="at(index, {{ $column }}).length > 0 ? cellText(index, {{ $column }}) : row"></b><span class="block truncate" x-text="at(index, {{ $column }}).length > 0 ? row : cellText(index, {{ $column }})"></span></span>
    @else
        <b class="block truncate" x-text="cellState(index, {{ $column }}) === 'free' ? '+' : cellText(index, {{ $column }})"></b><span class="block truncate" x-text="cellNote(index, {{ $column }})"></span>
    @endif
</button>
