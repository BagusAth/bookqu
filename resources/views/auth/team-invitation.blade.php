<x-auth.layout title="Undangan tim" heading="Undangan tim BookQu" noindex :scripts="false" aside="Kerja bareng di satu kalender, tanpa saling menunggu kabar."
    :intro="$invite ? 'Undangan ini untuk '.$invite->email.'.' : null">
    @if ($invite)
        @if ($errors->any())
            <x-ui.banner tone="danger" class="mb-5" title="Undangan belum diterima">{{ $errors->first() }}</x-ui.banner>
        @endif
        @guest
            @unless ($googleProfile)
                @include('auth.partials.google-button', ['label' => 'Terima dengan Google', 'origin' => 'undangan', 'divider' => 'atau tanpa Google'])
            <form method="POST" action="{{ route('team-invitation.login') }}">
                @csrf
                <button type="submit" class="bq-btn bq-btn-secondary min-h-13 w-full text-base">Saya sudah punya akun</button>
            </form>
            <p class="my-4 text-center text-bq-body text-bq-text-muted">atau buat akun dengan email undangan</p>
            @endunless
        @endguest
        <form method="POST" action="{{ route('team-invitation.accept') }}" class="grid gap-4">
            @csrf
            @guest
                <x-auth.text-field name="name" label="Nama lengkap" autocomplete="name" maxlength="100" :value="$googleProfile['name'] ?? ''" />
                <x-auth.text-field name="nomorhp" label="Nomor WhatsApp" type="tel" autocomplete="tel" maxlength="20" />
                @foreach ($googleProfile ? [] : ['password' => 'Kata sandi', 'password_confirmation' => 'Ulangi kata sandi'] as $field => $label)
                    <div class="grid gap-1.5">
                        <label for="{{ $field }}" class="bq-label">{{ $label }}</label>
                        <input id="{{ $field }}" type="password" name="{{ $field }}" autocomplete="new-password" required class="bq-input min-h-13 w-full" @error($field) aria-invalid="true" @enderror>
                    </div>
                @endforeach
            @endguest
            <button type="submit" class="bq-btn bq-btn-primary min-h-13 w-full text-base">Terima undangan</button>
        </form>
        @if ($googleProfile)
            <p class="mt-4 text-center text-bq-body text-bq-text-muted">Bukan untuk bergabung? <a href="{{ route('auth.google.complete') }}" class="bq-link inline-flex min-h-11 items-center">Daftarkan bisnis sendiri</a></p>
        @endif
    @else
        <p class="text-bq-form text-bq-text-muted">Link undangan tidak tersedia. Buka kembali email undangan, atau minta pemilik bisnis mengirim undangan baru.</p>
        <a href="{{ route('login') }}" class="bq-btn bq-btn-secondary mt-5 w-full">Ke halaman masuk</a>
    @endif
    <form id="invitation-exchange" method="POST" action="{{ route('team-invitation.exchange') }}" hidden>
        @csrf
        <input type="hidden" name="credential">
    </form>
    <script>
        const credential = window.location.hash.slice(1);
        if (/^[a-f0-9]{32}\.[a-f0-9]{64}$/.test(credential)) {
            history.replaceState(null, '', window.location.pathname);
            const form = document.getElementById('invitation-exchange');
            form.elements.namedItem('credential').value = credential;
            form.submit();
        }
    </script>
</x-auth.layout>
