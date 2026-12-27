{{-- What each session block means: a small copy of the block itself, so colour and shape match (Beranda, Kalender). `states` is [state => name]. --}}
@props(['states'])

@foreach ($states as $state => $name)
    <span class="inline-flex items-center gap-2"><span aria-hidden="true" class="bq-block-key {{ $state === 'paid' ? '' : 'bq-block-'.$state }}"></span>{{ $name }}</span>
@endforeach
