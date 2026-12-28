{{--
    Sign up in two short steps on one form: the person, then the business. BQ-172: the same form completes a
    Google registration, which only needs the business. The step that is not shown is a disabled fieldset
    while the first step is checked, so the browser checks only what the visitor sees.
--}}
@php
    $googleProfile = $googleProfile ?? null;
    $planParam = old('plan', request('plan'));
    $selectedPlan = strtolower(trim((string) (is_scalar($planParam) ? $planParam : '')));
    $planLabel = \App\Domain\Subscription\PlanCapability::exists($selectedPlan) ? \App\Domain\Subscription\PlanCapability::label($selectedPlan) : null;
    $businessFields = ['nomorhp', 'nama_bisnis', 'jenis_bisnis', 'alamat', 'terms'];
    // 0 shows both parts at once: after a refusal the password is empty again and must stay in sight.
    $startStep = match (true) {
        (bool) $googleProfile => 2,
        $errors->any() => 0,
        default => 1,
    };
@endphp

<x-auth.layout title="Daftar" :heading="$googleProfile ? 'Lengkapi data bisnis' : 'Daftar akun baru'"
    :intro="$googleProfile ? 'Satu langkah lagi untuk mulai memakai BookQu dengan akun Google Anda.' : 'Gratis, tanpa kartu kredit.'"
    aside="Mulai gratis. Link booking Anda siap dibagikan hari ini juga.">
    <x-slot:scene><x-auth.share /></x-slot:scene>
    <x-auth.messages title="Pendaftaran belum berhasil" :fields="['name', 'email', 'password', 'password_confirmation', ...$businessFields]" />

    @if ($earlyAccessEmail)
        <div class="mb-5 rounded-bq-control bg-bq-primary-light px-4 py-3 text-bq-body break-words">
            @if ($earlyAccessIsForOtherEmail ?? false)
                <p>Premium gratis {{ $trialDays }} hari berlaku untuk {{ $earlyAccessEmail }}, bukan untuk akun Google ini.</p>
            @else
                <p class="font-bold">Premium gratis {{ $trialDays }} hari menunggu Anda</p>
                <p class="mt-0.5">Buat akun dengan email yang Anda daftarkan, {{ $earlyAccessEmail }}, supaya Premium langsung aktif.</p>
            @endif
        </div>
    @elseif ($planLabel !== null)
        <div class="mb-5 rounded-bq-control bg-bq-primary-light px-4 py-3 text-bq-body">
            <p class="font-bold">Paket Terpilih: {{ $planLabel }}</p>
            <p class="mt-0.5">Akun Anda mulai di paket Basic yang gratis. Paket lain bisa dipilih kapan saja di Paket &amp; Tagihan.</p>
            @if ($offersEarlyAccess ?? false)
                <p class="mt-0.5">Ingin mencoba Premium gratis {{ $trialDays }} hari dulu? <a href="{{ route('early-access') }}#daftar" class="bq-link underline">Daftar early access</a></p>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ $googleProfile ? route('auth.google.complete.store') : route('register.store') }}"
        x-data="{
            step: {{ $startStep }}, loading: false, mismatch: false,
            send(event) {
                if (this.step !== 2) {
                    if (this.$refs.first.querySelector('#password').value !== this.$refs.first.querySelector('#password_confirmation').value) {
                        event.preventDefault();
                        this.mismatch = true;
                        document.getElementById('password_confirmation').focus();
                        return;
                    }
                }
                if (this.step === 1) {
                    event.preventDefault();
                    this.show(2, 'nama_bisnis');
                    return;
                }
                this.loading = true;
            },
            show(step, field) {
                this.step = step;
                this.$nextTick(() => document.getElementById(field)?.focus());
            },
        }" x-on:submit="send($event)" x-on:pageshow.window="loading = false">
        @csrf
        @if (filled($selectedPlan))
            <input type="hidden" name="plan" value="{{ $selectedPlan }}">
        @endif

        @unless ($googleProfile)
            <p class="mb-5 flex items-center gap-3 text-bq-body font-semibold" role="status" x-show="step !== 0" @if ($startStep === 0) x-cloak @endif>
                <span x-text="'Langkah ' + step + ' dari 2'">Langkah {{ $startStep }} dari 2</span>
                <span class="flex grow gap-1.5" aria-hidden="true">
                    <span class="h-1.5 grow rounded-full bg-bq-primary"></span>
                    <span class="h-1.5 grow rounded-full" x-bind:class="step === 2 ? 'bg-bq-primary' : 'bg-bq-primary-border'"></span>
                </span>
            </p>

            <fieldset x-ref="first" x-show="step !== 2">
                <legend class="sr-only">Data Anda</legend>
                @if ($startStep === 0)
                    <p class="mb-4 text-bq-form">Demi keamanan, ketik lagi kata sandi Anda.</p>
                @else
                    @include('auth.partials.google-button', ['label' => 'Daftar dengan Google', 'origin' => 'daftar'])
                @endif
                <div class="grid gap-4">
                    <x-auth.text-field name="name" label="Nama lengkap" autocomplete="name" maxlength="100" :value="$prefill['name'] ?? null" />
                    <x-auth.text-field name="email" label="Email" type="email" autocomplete="username" inputmode="email" placeholder="nama@email.com" :value="$prefill['email'] ?? null" />
                    <x-auth.password name="password" label="Kata sandi" autocomplete="new-password" minlength="8" hint="Minimal 8 karakter." />
                    <x-auth.password name="password_confirmation" label="Ulangi kata sandi" autocomplete="new-password" x-on:input="mismatch = false" x-bind:aria-invalid="mismatch" />
                    <p x-show="mismatch" x-cloak role="alert" class="-mt-2 text-bq-small font-semibold text-bq-danger">Kata sandi belum sama. Ketik ulang kata sandi Anda.</p>
                    <button type="submit" x-show="step === 1" @if ($startStep === 0) x-cloak @endif class="bq-btn bq-btn-primary min-h-13 w-full text-base">Lanjut ke data bisnis</button>
                </div>
            </fieldset>
        @endunless

        <fieldset x-bind:disabled="step === 1" x-show="step !== 1" @if ($startStep === 1) x-cloak @endif @class(['mt-4' => $startStep === 0])>
            <legend class="sr-only">Data bisnis</legend>
            @unless ($googleProfile)
                <div class="mb-4" x-show="step === 2" @if ($startStep === 0) x-cloak @endif>
                    <button type="button" x-on:click="show(1, 'name')" class="bq-link -mt-3 inline-flex min-h-11 cursor-pointer items-center gap-1 text-bq-body"><x-owner.icon name="chevron-left" class="size-4" />Kembali ke data Anda</button>
                    <h2 class="text-bq-section">Tentang bisnis Anda</h2>
                </div>
            @endunless
            <div class="grid gap-4">
                @if ($googleProfile)
                    <x-auth.text-field name="name" label="Nama lengkap" autocomplete="name" :value="$googleProfile['name'] ?? ''" />
                    <div class="grid gap-1.5">
                        <label for="email" class="bq-label">Email</label>
                        <input id="email" type="email" value="{{ $googleProfile['email'] ?? '' }}" readonly class="bq-input min-h-13 w-full bg-bq-background">
                    </div>
                @endif
                <x-auth.text-field name="nama_bisnis" label="Nama bisnis" autocomplete="organization" placeholder="Contoh: Studio Yoga Sehat" :value="$prefill['nama_bisnis'] ?? null" />
                <x-auth.text-field name="jenis_bisnis" label="Jenis bisnis" list="jenis-bisnis" autocomplete="off" placeholder="Contoh: salon" :value="$prefill['jenis_bisnis'] ?? null" />
                <datalist id="jenis-bisnis">
                    @foreach (['Salon', 'Barbershop', 'Studio foto', 'Studio musik', 'Klinik kecantikan', 'Lapangan olahraga', 'Kursus', 'Rental kendaraan', 'Ruang rapat'] as $businessType)
                        <option value="{{ $businessType }}"></option>
                    @endforeach
                </datalist>
                <x-auth.text-field name="alamat" label="Alamat bisnis" autocomplete="street-address" placeholder="Jl. Contoh No. 1, Kota" />
                <x-auth.text-field name="nomorhp" label="Nomor WhatsApp" type="tel" autocomplete="tel" inputmode="tel" placeholder="0812 3456 7890" maxlength="20" pattern="\+?([0-9][ \-]?){9,14}[0-9]" title="Isi 10 sampai 15 angka, misalnya 0812 3456 7890" :value="$prefill['nomorhp'] ?? null" />
                <div>
                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-bq-form">
                        <input type="checkbox" name="terms" class="size-5 shrink-0 rounded" @checked(old('terms')) required @error('terms') aria-invalid="true" @enderror>
                        <span>Saya setuju dengan <a href="{{ route('terms-conditions') }}" target="_blank" rel="noopener noreferrer" class="bq-link underline">Syarat &amp; Ketentuan</a> dan <a href="{{ route('privacy-policy') }}" target="_blank" rel="noopener noreferrer" class="bq-link underline">Kebijakan Privasi</a></span>
                    </label>
                    @error('terms')
                        <p class="text-bq-small font-semibold text-bq-danger">{{ $message }}</p>
                    @enderror
                </div>
                <x-auth.submit :label="$googleProfile ? 'Mulai pakai BookQu' : 'Daftar sekarang'" loading-label="Membuat akun…" />
            </div>
        </fieldset>
    </form>

    <x-slot:footer>Sudah punya akun? <a href="{{ route('login') }}" class="bq-link inline-flex min-h-11 items-center">Masuk</a></x-slot:footer>
</x-auth.layout>
