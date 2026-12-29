{{--
    Asking for a payout, on the page: amount, account, check (owner-portal.md §8.12). The same request key is sent again after
    a lost connection, so one request never becomes two payouts.
--}}
@php
    $available = (int) floor($summary['available']);
    $maxAmount = $payoutRules['cap'] !== null ? min($available, $payoutRules['cap']) : $available;
    $refused = $errors->has('jumlah') || $errors->has('payout_account_id') || $errors->has('request_key');
    $limits = 'Minimal '.$rupiah($payoutRules['min']).($payoutRules['cap'] !== null ? ', paling banyak '.$rupiah($payoutRules['cap']).' per pengajuan' : '').'.';
    $payoutState = [
        'min' => $payoutRules['min'],
        'max' => $maxAmount,
        'available' => $available,
        'amount' => (string) old('jumlah', ''),
        'accountId' => (string) old('payout_account_id', $main?->id),
        'step' => $errors->has('jumlah') || ! $refused ? 1 : ($errors->has('payout_account_id') ? 2 : 3),
        'accounts' => $accounts->map(fn ($account): array => ['id' => $account->id, 'bank' => $account->bank_kode, 'end' => substr((string) $account->nomor_rekening, -4), 'holder' => $account->nama_pemilik_rekening])->values(),
    ];
@endphp

<div x-data="ownerPayout({{ \Illuminate\Support\Js::from($payoutState) }})">
    <x-owner.inline-form id="cairkan" icon="wallet" title="Berapa yang dicairkan?" title-expr="heading" :initially-open="$refused">
        <div class="grid max-w-2xl grid-cols-[minmax(0,1fr)] gap-4">
            <div x-show="!payoutUnconfirmed" class="grid grid-cols-3 gap-1.5" aria-hidden="true">
                @foreach ([1, 2, 3] as $number)<span class="h-1.5 rounded-full" x-bind:class="step >= {{ $number }} ? 'bg-bq-selected-border' : 'bg-bq-surface-2'"></span>@endforeach
            </div>

            <div x-show="step === 1" class="grid gap-3">
                <p class="sr-only">Langkah 1 dari 3: jumlah</p>
                <label for="withdraw-amount" class="block cursor-text rounded-bq-panel bg-bq-primary-light px-5 py-4 has-focus-visible:outline-3 has-focus-visible:outline-bq-primary">
                    <span class="block font-semibold text-bq-text">Jumlah</span>
                    <span class="bq-num mt-1 flex items-baseline gap-2 text-3xl font-bold sm:text-4xl text-bq-ink"><span class="text-2xl text-bq-text-muted">Rp</span>
                        <input id="withdraw-amount" type="text" inputmode="numeric" autocomplete="off" placeholder="0" x-bind:value="amount === '' ? '' : formatted(amount)" x-on:input="typeAmount($el)" x-on:keydown.enter.prevent="if (amountProblem() === '') goTo(2)" aria-describedby="withdraw-help" x-bind:aria-invalid="amount !== '' && amountProblem() !== ''" class="w-full min-w-0 bg-transparent p-0 outline-none placeholder:text-bq-text-muted/60"></span>
                </label>
                <div class="flex flex-wrap gap-2">
                    @foreach ([1000000 => 'Rp1 juta', 3000000 => 'Rp3 juta', 5000000 => 'Rp5 juta'] as $value => $text)
                        @if ($value >= $payoutRules['min'] && $value < $maxAmount)<button type="button" class="bq-chip border border-bq-border" x-bind:class="Number(amount) === {{ $value }} && 'bq-chip-on'" x-on:click="amount = '{{ $value }}'">{{ $text }}</button>@endif
                    @endforeach
                    @if ($maxAmount >= $payoutRules['min'])<button type="button" class="bq-chip border border-bq-border" x-bind:class="Number(amount) === max && 'bq-chip-on'" x-on:click="amount = String(max)">{{ $maxAmount < $available ? 'Paling banyak' : 'Semua' }}</button>@endif
                </div>
                <div id="withdraw-help" aria-live="polite">
                    <p x-show="amount === '' || amountProblem() !== ''" x-text="amount === '' ? @js($limits) : amountProblem()" x-bind:class="amount === '' ? 'text-bq-text-muted' : 'font-medium text-bq-danger'" data-payout-amount-problem>{{ $limits }}</p>
                    <p x-show="amountProblem() === ''" x-cloak class="text-bq-text-muted">Sisa di saldo Rp<span class="bq-num" x-text="formatted(available - Number(amount))"></span>.</p>
                    <p x-show="payoutErrors.jumlah" x-cloak x-text="payoutErrors.jumlah?.[0]" class="font-medium text-bq-danger" role="alert"></p>
                    @error('jumlah')<p class="font-medium text-bq-danger">{{ $message }}</p>@enderror
                </div>
            </div>

            <fieldset x-show="step === 2" x-cloak class="grid min-w-0 grid-cols-[minmax(0,1fr)] gap-2.5">
                <legend class="sr-only">Langkah 2 dari 3: rekening tujuan</legend>
                @foreach ($accounts as $account)
                    <label class="flex min-h-16 cursor-pointer items-center gap-4 rounded-bq-panel border border-bq-border px-4 py-3 has-checked:border-2 has-checked:border-bq-primary has-checked:bg-bq-primary-light">
                        <span class="grid h-9 min-w-14 place-items-center rounded-bq-small bg-bq-surface-2 px-2 text-bq-small font-bold text-bq-ink">{{ $account->bank_kode }}</span>
                        <span class="min-w-0 flex-1"><b class="block text-bq-ink">Akhiran {{ substr((string) $account->nomor_rekening, -4) }}</b><span class="block truncate text-bq-small text-bq-text-muted" title="{{ $account->nama_pemilik_rekening }}">{{ $account->nama_pemilik_rekening }}{{ $account->is_default ? ', utama' : '' }}</span></span>
                        <input type="radio" value="{{ $account->id }}" x-model="accountId">
                    </label>
                @endforeach
                <p x-show="payoutErrors.payout_account_id" x-text="payoutErrors.payout_account_id?.[0]" class="font-medium text-bq-danger" role="alert"></p>
                @error('payout_account_id')<p class="font-medium text-bq-danger">{{ $message }}</p>@enderror
            </fieldset>

            <div x-show="step === 3" x-cloak class="grid gap-3">
                <p class="sr-only">Langkah 3 dari 3: periksa</p>
                <x-ui.banner x-show="payoutUnconfirmed" tone="warning" title="Tekan Coba lagi" description="Koneksi terputus sebelum BookQu menjawab. Permintaan yang sama tidak menjadi dua pencairan, dan saldo hanya ditahan sekali." />
                <div class="rounded-bq-panel bg-bq-primary-light px-5 py-4">
                    <p class="bq-num text-3xl font-bold wrap-anywhere text-bq-ink sm:text-4xl">Rp<span x-text="formatted(amount)"></span></p>
                    <p class="mt-1 text-bq-form wrap-anywhere text-bq-text">ke <span x-text="target?.bank"></span> akhiran <span class="bq-num" x-text="target?.end"></span><br>atas nama <span x-text="target?.holder"></span></p>
                </div>
                <p x-show="!payoutUnconfirmed" class="flex items-start gap-2 text-bq-text-muted"><x-owner.icon name="info" class="mt-0.5 size-4.5 shrink-0" />Jumlah ini langsung ditahan dari saldo. Tim BookQu memeriksa lalu mentransfer di jam kerja.</p>
                <p x-show="payoutErrors.request_key" x-text="payoutErrors.request_key?.[0]" x-cloak role="alert" class="font-medium text-bq-danger"></p>
                @error('request_key')<p class="font-medium text-bq-danger">{{ $message }}</p>@enderror
                <form id="withdraw-form" method="POST" action="{{ route('owner.payouts.request') }}" x-ref="payoutForm" x-on:submit.prevent="submitPayout($el)">
                    @csrf
                    <input type="hidden" name="request_key" value="{{ old('request_key', $requestKey) }}">
                    <input type="hidden" name="jumlah" x-bind:value="amount">
                    <input type="hidden" name="payout_account_id" x-bind:value="accountId">
                </form>
            </div>
        </div>
        <x-slot:footer>
            <x-ui.button x-show="step === 1" x-on:click="hide()">Batal</x-ui.button>
            <x-ui.button x-show="step > 1 && !payoutUnconfirmed" x-cloak x-on:click="goTo(step - 1)" ::disabled="payoutSubmitting">Kembali</x-ui.button>
            <x-ui.button variant="primary" x-show="step < 3" x-on:click="goTo(step + 1)" x-bind:disabled="step === 1 ? amountProblem() !== '' : !target">Lanjut</x-ui.button>
            <button type="submit" form="withdraw-form" class="bq-btn bq-btn-primary" x-show="step === 3 && !payoutUnconfirmed" x-cloak :disabled="payoutSubmitting" x-text="payoutSubmitting ? 'Memproses…' : 'Ajukan pencairan'">Ajukan pencairan</button>
            <x-ui.button x-show="payoutUnconfirmed" x-cloak x-on:click="hide()">Nanti saja</x-ui.button>
            <x-ui.button id="payout-retry" variant="primary" x-show="payoutUnconfirmed" x-cloak x-on:click="submitPayout($refs.payoutForm)" x-bind:disabled="payoutSubmitting">Coba lagi</x-ui.button>
        </x-slot:footer>
    </x-owner.inline-form>
</div>
