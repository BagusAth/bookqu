@extends('layouts.admin-layout')

@section('title', 'Kode uji coba')

@section('content')
    <x-owner.page-header title="Kode uji coba" purpose="Kode yang membuka Premium gratis untuk sementara. Bagikan langsung ke bisnis yang dituju." />

    <x-ui.panel title="Buat kode">
        <form method="POST" action="{{ route('admin.trial-codes.store') }}" class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @csrf
            @foreach ([['code', 'Kode', 'text', 'BARBER30'], ['trial_days', 'Lama (hari)', 'number', '30'], ['max_uses', 'Jumlah pemakaian', 'number', '10'], ['expires_on', 'Berlaku sampai', 'date', '']] as [$name, $label, $type, $example])
                <label class="grid gap-1 text-bq-small">{{ $label }}
                    <x-ui.input :name="$name" :type="$type" :value="old($name)" :placeholder="$example" required autocomplete="off" />
                    @error($name)<span role="alert" class="text-bq-danger">{{ $message }}</span>@enderror
                </label>
            @endforeach
            <x-ui.button type="submit" variant="primary">Buat kode</x-ui.button>
        </form>
    </x-ui.panel>

    <x-ui.panel flush>
        @if ($codes->isEmpty())
            <x-ui.empty icon="tag" title="Belum ada kode" description="Kode yang Anda buat muncul di sini bersama jumlah pemakaiannya." />
        @else
            <ul class="divide-y divide-bq-border">
                @foreach ($codes as $code)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <p class="font-medium text-bq-ink">{{ $code->code }}</p>
                            <p class="bq-num text-bq-small text-bq-text-muted">{{ $code->trial_days }} hari · dipakai {{ $code->used_count }} dari {{ $code->max_uses }} · sampai {{ $code->expires_at->format('d M Y') }}</p>
                        </div>
                        @if ($code->isUsable())
                            <form method="POST" action="{{ route('admin.trial-codes.disable', $code) }}">
                                @csrf @method('PATCH')
                                <x-ui.button type="submit">Matikan</x-ui.button>
                            </form>
                        @else
                            <x-ui.status-dot tone="info">Tidak berlaku</x-ui.status-dot>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.panel>

    {{ $codes->links() }}
@endsection
