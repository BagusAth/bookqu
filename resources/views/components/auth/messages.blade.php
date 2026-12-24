{{--
    Result and error at the top of an account form. Errors that belong to a listed field show under that
    field, so here they are only announced; any other error is written out.
--}}
@props(['title', 'fields' => []])

@if (session('status'))
    <x-ui.banner tone="success" class="mb-5" :title="session('status')" />
@endif
@if ($errors->any())
    @php($otherErrors = collect($errors->getMessages())->except($fields)->flatten())
    <x-ui.banner tone="danger" class="mb-5" :title="$title">
        {{ $otherErrors->isNotEmpty() ? $otherErrors->join(' ') : 'Periksa pesan di bawah kolom yang bertanda merah.' }}
    </x-ui.banner>
@endif
