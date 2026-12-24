@extends('layouts.admin-layout')

@section('title', 'Kode uji coba')

@section('content')
    <x-owner.page-header title="Kode uji coba" purpose="Kode yang membuka Premium gratis untuk sementara. Bagikan langsung ke bisnis yang dituju." />

    <x-ui.panel title="Buat kode">
        <form method="POST" action="{{ route('admin.trial-codes.store') }}" class="grid items-start gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @csrf
            @foreach ([['code', 'Kode', 'text', 'BARBER30'], ['trial_days', 'Lama (hari)', 'number', '30'], ['max_uses', 'Jumlah pemakaian', 'number', '10'], ['expires_on', 'Berlaku sampai', 'date', '']] as [$name, $label, $type, $example])
                <label class="grid content-start gap-1.5 self-start bq-label">{{ $label }}
                    <x-ui.input :name="$name" :type="$type" :value="old($name)" :placeholder="$example" required autocomplete="off" />
                    @error($name)<span role="alert" class="text-bq-danger">{{ $message }}</span>@enderror
                </label>
            @endforeach
            <x-ui.button type="submit" variant="primary" class="lg:mt-[1.5rem]">Buat kode</x-ui.button>
        </form>
    </x-ui.panel>

    <x-ui.panel flush>
        @if ($codes->isEmpty())
            <x-ui.empty icon="tag" title="Belum ada kode" description="Kode yang Anda buat muncul di sini bersama jumlah pemakaiannya." />
        @else
            <ul class="divide-y divide-bq-border">
                @foreach ($codes as $code)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-5">
                        <div>
                            <p class="font-mono text-lg font-bold">{{ $code->code }}</p>
                            <p class="bq-num text-bq-body text-bq-text-muted">{{ $code->trial_days }} hari · dipakai {{ $code->used_count }} dari {{ $code->max_uses }} · sampai {{ $code->expires_at->translatedFormat('j M Y') }}</p>
                        </div>
                        @if ($code->isUsable())
                            <form method="POST" action="{{ route('admin.trial-codes.disable', $code) }}">
                                @csrf @method('PATCH')
                                <x-ui.button type="submit">Matikan</x-ui.button>
                            </form>
                        @else
                            <x-ui.badge>{{ match (true) { $code->disabled_at !== null => 'Dimatikan', $code->used_count >= $code->max_uses => 'Habis dipakai', default => 'Kedaluwarsa' } }}</x-ui.badge>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.panel>

    {{ $codes->links() }}
@endsection
