<x-auth.layout title="Verifikasi email" heading="Cek email Anda" picture="rapat" second-picture="wisuda" aside="Satu klik lagi, lalu bisnis Anda siap menerima booking.">
    @if (auth()->user()?->email)
        <p class="-mt-4 mb-5 text-bq-form text-bq-text-muted">Kami mengirim tautan aktivasi ke <strong class="break-all text-bq-ink">{{ auth()->user()->email }}</strong>.</p>
    @endif
    @if (session('status'))
        <x-ui.banner tone="success" class="mb-5" :title="session('status')" />
    @endif

    <ol class="grid gap-3 text-bq-form">
        @foreach (['Buka kotak masuk email Anda.', 'Klik tombol di email dari BookQu.', 'Belum ada? Periksa folder spam, lalu kirim ulang.'] as $step)
            <li class="flex items-center gap-3"><span class="bq-num grid size-8 shrink-0 place-items-center rounded-full bg-bq-primary-light font-bold text-bq-primary">{{ $loop->iteration }}</span>{{ $step }}</li>
        @endforeach
    </ol>

    <form method="POST" action="{{ route('verification.send') }}" class="mt-6"
    x-data="{
        countdown: {{ session('status') ? 60 : 0 }},
        loading: false,
        init() {
            const storedExpiry = localStorage.getItem('bq_verify_cooldown');
            if (storedExpiry) {
                const remaining = Math.round((parseInt(storedExpiry, 10) - Date.now()) / 1000);
                if (remaining > 0) {
                    this.countdown = Math.max(this.countdown, remaining);
                } else {
                    localStorage.removeItem('bq_verify_cooldown');
                }
            }
            if (this.countdown > 0) {
                this.startCooldown();
            }
        },
        startCooldown() {
            localStorage.setItem('bq_verify_cooldown', (Date.now() + this.countdown * 1000).toString());
            const timer = setInterval(() => {
                this.countdown--;
                if (this.countdown <= 0) {
                    clearInterval(timer);
                    localStorage.removeItem('bq_verify_cooldown');
                }
            }, 1000);
        },
        handleSubmit() {
            this.loading = true;
            this.countdown = 60;
            localStorage.setItem('bq_verify_cooldown', (Date.now() + 60000).toString());
        }
    }" x-on:submit="handleSubmit">
        @csrf
        <button type="submit" x-bind:disabled="loading || countdown > 0" class="bq-btn bq-btn-primary min-h-13 w-full text-base">
            <span x-text="countdown > 0 ? 'Kirim ulang dalam ' + countdown + ' detik' : (loading ? 'Mengirim…' : 'Kirim ulang tautan')">Kirim ulang tautan</span>
        </button>
    </form>

    <x-slot:footer>
        Salah email?
        <form method="POST" action="{{ route('logout') }}" class="inline"
            x-data="{
                submitting: false,
                error: '',
                async logout() {
                    this.submitting = true;
                    this.error = '';
                    try {
                        const response = await fetch(this.$el.action, {
                            method: 'POST',
                            body: new FormData(this.$el),
                            credentials: 'same-origin',
                            headers: { Accept: 'application/json' }
                        });
                        if (response.status === 419) {
                            window.location.reload();
                            return;
                        }
                        if (!response.ok) {
                            throw new Error('logout-failed');
                        }
                        window.location.assign(response.url);
                    } catch {
                        this.error = 'Tidak dapat keluar. Periksa koneksi dan coba lagi.';
                    } finally {
                        this.submitting = false;
                    }
                }
            }" x-on:submit.prevent="logout">
            @csrf
            <button type="submit" x-bind:disabled="submitting" class="bq-link inline-flex min-h-11 cursor-pointer items-center">Keluar dari akun</button>
            <p x-show="error" x-text="error" role="alert" class="text-bq-body text-bq-danger" x-cloak></p>
        </form>
    </x-slot:footer>
</x-auth.layout>
