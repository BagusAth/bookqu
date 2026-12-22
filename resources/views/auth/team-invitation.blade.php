<x-auth.layout title="Undangan tim" heading="Undangan tim BookQu" noindex :scripts="false" picture="ruang" second-picture="rapat" aside="Kerja bareng di satu kalender, tanpa saling menunggu kabar."
    :intro="$invite ? 'Undangan ini untuk '.$invite->email.'.' : null">
    @if ($invite)
        @if ($errors->any())
            <x-ui.banner tone="danger" class="mb-5" title="Undangan belum diterima">{{ $errors->first() }}</x-ui.banner>
        @endif
        @guest
            <form method="POST" action="{{ route('team-invitation.login') }}">
                @csrf
                <button type="submit" class="bq-btn bq-btn-secondary min-h-13 w-full text-base">Saya sudah punya akun</button>
            </form>
            <p class="my-4 text-center text-bq-body text-bq-text-muted">atau buat akun dengan email undangan</p>
        @endguest
        <form method="POST" action="{{ route('team-invitation.accept') }}" class="grid gap-4">
            @csrf
            @guest
                <x-auth.text-field name="name" label="Nama lengkap" autocomplete="name" maxlength="100" />
                <x-auth.text-field name="nomorhp" label="Nomor WhatsApp" type="tel" autocomplete="tel" maxlength="20" />
                @foreach (['password' => 'Kata sandi', 'password_confirmation' => 'Ulangi kata sandi'] as $field => $label)
                    <div class="grid gap-1.5">
                        <label for="{{ $field }}" class="bq-label">{{ $label }}</label>
                        <input id="{{ $field }}" type="password" name="{{ $field }}" autocomplete="new-password" required class="bq-input min-h-13 w-full" @error($field) aria-invalid="true" @enderror>
                    </div>
                @endforeach
            @endguest
            <button type="submit" class="bq-btn bq-btn-primary min-h-13 w-full text-base">Terima undangan</button>
        </form>
    @else
        <p class="text-bq-form text-bq-text-muted">Tautan undangan tidak tersedia. Buka kembali email undangan, atau minta pemilik bisnis mengirim undangan baru.</p>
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
