{{--
    The board of the example day, on Beranda and in Kalender: services down, hours across. On a phone the same cells
    stand per hour, as in the app. `from` is the first hour to show.
--}}
@props(['from' => 0])

<div class="lp-own-board max-lg:hidden" style="--hours: {{ 7 - $from }}">
    <div class="lp-own-hours" aria-hidden="true"><span></span><template x-for="(hour, column) in hours.slice({{ $from }})" x-bind:key="hour"><span class="bq-num"><span x-bind:data-now="column + {{ $from }} === 1 ? '' : null" x-text="column + {{ $from }} === 1 ? '16.10' : hour"></span></span></template></div>
    <template x-for="(row, index) in kind.rows" x-bind:key="row">
        <div class="lp-own-hours">
            <p class="flex min-w-0 items-center gap-2"><img x-bind:src="pictureOf(index)" alt="" class="lp-own-pic"><b class="truncate text-bq-small leading-tight" x-text="row" x-bind:title="row"></b></p>
            <template x-for="(hour, position) in hours.slice({{ $from }})" x-bind:key="hour">
                <x-public.landing.demo-cell :column="'position + '.$from" />
            </template>
        </div>
    </template>
</div>
<div class="lg:hidden">
    <template x-for="(hour, position) in hours.slice({{ $from }}{{ $from ? ', 4' : '' }})" x-bind:key="hour">
        <div class="lp-own-hour"><b class="bq-num" x-bind:data-now="position + {{ $from }} === 1 ? '' : null" x-text="hour"></b>
            <div class="grid min-w-0 gap-1.5">
                <template x-for="(row, index) in kind.rows" x-bind:key="row"><x-public.landing.demo-cell :column="'position + '.$from" phone /></template>
            </div>
        </div>
    </template>
</div>
