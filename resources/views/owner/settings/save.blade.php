{{-- The two buttons at the end of every settings form. --}}
<div class="flex flex-wrap justify-end gap-2">
    <x-ui.button :href="route('owner.settings', ['tab' => $tab])" data-discard>Batalkan perubahan</x-ui.button>
    <x-ui.button type="submit" variant="primary" x-bind:disabled="sending"><span x-text="sending ? 'Menyimpan…' : {{ \Illuminate\Support\Js::from($save) }}">{{ $save }}</span></x-ui.button>
</div>
