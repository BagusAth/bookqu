{{-- Payout accounts (D-004): rows in one panel, the primary one named, and beside them what a payout
    asks for. Adding, changing and deleting ask for the password. --}}
@php
    $canAdd = $accountHasPassword && $accounts->count() < $maxAccounts;
    $deleting = old('_action') === 'delete_account' && $errors->hasAny(['current_password', 'rekening']);
    $blank = ['id' => null, 'bank_kode' => '', 'nomor_rekening' => '', 'nama_pemilik_rekening' => ''];
    $refused = old('_action') === 'save_account' && $errors->hasAny(['bank_kode', 'nomor_rekening', 'nama_pemilik_rekening', 'current_password', 'rekening']);
    $accountState = [
        'account' => $refused ? ['id' => old('account_id') ?: null, 'bank_kode' => old('bank_kode', ''), 'nomor_rekening' => old('nomor_rekening', ''), 'nama_pemilik_rekening' => old('nama_pemilik_rekening', '')] : $blank,
        'deleteId' => old('delete_id'),
        'names' => $accounts->mapWithKeys(fn ($account): array => [$account->id => [$account->bank_kode.', akhiran '.substr((string) $account->nomor_rekening, -4), $account->nama_pemilik_rekening]]),
    ];
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] gap-4"
    x-data="{
        ...{{ \Illuminate\Support\Js::from($accountState) }},
        url(template, id) { return template.replace('__ID__', encodeURIComponent(id)); },
        edit(account, trigger) {
            this.account = { ...{{ \Illuminate\Support\Js::from($blank) }}, ...(account || {}) };
            $dispatch('open-dialog', { id: 'rekening-form', trigger });
        },
        remove(id, trigger) {
            this.deleteId = id;
            $dispatch('open-dialog', { id: 'hapus-rekening', trigger });
        },
    }"
    @if ($deleting) x-init="$nextTick(() => remove(deleteId, null))" @endif
>
    @unless ($accountHasPassword)
        <x-ui.banner title="Buat kata sandi dulu" description="Rekening hanya bisa ditambah atau diubah dengan kata sandi, supaya saldo Anda aman. Anda tetap bisa masuk dengan Google.">
            <x-slot:action><x-ui.button variant="primary" :href="route('owner.settings', ['tab' => 'account']).'#cara-masuk'">Buat kata sandi</x-ui.button></x-slot:action>
        </x-ui.banner>
    @endunless

    @if ($accountHasPassword)
    <x-owner.inline-form id="rekening-form" icon="wallet" title="Tambah rekening" title-expr="account.id ? 'Ubah rekening' : 'Tambah rekening'" description="Uang dari BookQu ditransfer ke sini." :initially-open="$refused">
        <form id="payout-account-form" method="POST" x-bind:action="account.id ? url(@js(route('owner.payout-accounts.update', ['account' => '__ID__'])), account.id) : @js(route('owner.payout-accounts.store'))" class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @2xl/page:grid-cols-2 @2xl/page:gap-x-5">
            @csrf
            <input type="hidden" name="_method" value="PUT" x-bind:disabled="!account.id">
            <input type="hidden" name="_action" value="save_account">
            <input type="hidden" name="account_id" x-bind:value="account.id || ''">
            {{-- The number and holder are never kept in the session (bootstrap/app.php), so a refused form asks for them again. --}}
            @if ($refused)<x-ui.banner class="@2xl/page:col-span-2" title="Ketik ulang nomor dan nama pemilik" description="Keduanya sengaja tidak kami simpan saat isian ditolak." />@endif
            <x-ui.field label="Bank" for="account-bank" name="bank_kode">
                <x-ui.select id="account-bank" name="bank_kode" x-model="account.bank_kode" required>
                    <option value="">Pilih bank</option>
                    @foreach (config('banks', []) as $code => $name)<option value="{{ $code }}">{{ $name }}</option>@endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field label="Nomor rekening" for="account-number" name="nomor_rekening">
                <x-ui.input id="account-number" name="nomor_rekening" inputmode="numeric" autocomplete="off" required pattern="[0-9]{5,30}" title="Angka saja, 5 sampai 30 digit" x-model="account.nomor_rekening" />
            </x-ui.field>
            <x-ui.field label="Nama pemilik rekening" for="account-holder" name="nama_pemilik_rekening" hint="Harus sama dengan nama di buku tabungan.">
                <x-ui.input id="account-holder" name="nama_pemilik_rekening" maxlength="150" required x-model="account.nama_pemilik_rekening" />
            </x-ui.field>
            <div class="grid gap-1.5">
                <label for="account-password" class="bq-label">Kata sandi akun Anda</label>
                <x-ui.input id="account-password" type="password" name="current_password" required autocomplete="current-password" />
                <p class="bq-hint">Untuk memastikan ini benar Anda.</p>
                @if ($refused)<x-owner.field-error name="current_password" /><x-owner.field-error name="rekening" />@endif
            </div>
        </form>
        <x-slot:footer>
            <x-ui.button x-on:click="hide()">Batal</x-ui.button>
            <x-ui.button type="submit" form="payout-account-form" variant="primary">Simpan rekening</x-ui.button>
        </x-slot:footer>
    </x-owner.inline-form>
    @endif

    @if ($accounts->isEmpty())
        <x-owner.first-time scene="rapat" title="Belum ada rekening" description="Tambahkan rekening bank supaya saldo bisa dicairkan. Anda bisa menyimpan sampai {{ $maxAccounts }} rekening.">
            @if ($accountHasPassword)
                <x-slot:action><x-ui.button variant="primary" icon="plus" id="payout-account-create" x-on:click="edit(null, $el)">Tambah rekening</x-ui.button></x-slot:action>
            @endif
        </x-owner.first-time>
    @else
        <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,1fr)_21rem]">
            <ul class="bq-rows" aria-label="Rekening tersimpan">
                @foreach ($accounts as $account)
                    @php $edit = ['id' => $account->id, 'bank_kode' => $account->bank_kode, 'nomor_rekening' => $account->nomor_rekening, 'nama_pemilik_rekening' => $account->nama_pemilik_rekening]; @endphp
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-3 border-bq-border p-4 not-first:border-t sm:p-5" aria-label="{{ $account->bank_nama }} {{ $account->masked_number }}">
                        <span class="grid h-13 min-w-16 shrink-0 place-items-center rounded-bq-control bg-bq-surface-2 px-2.5 font-bold text-bq-ink">{{ $account->bank_kode }}</span>
                        <div class="min-w-0 flex-1 basis-44">
                            <p class="flex flex-wrap items-center gap-x-3"><b class="bq-num text-bq-figure-medium text-bq-ink">{{ $account->masked_number }}</b>@if ($account->is_default)<x-ui.status-dot tone="success">Utama</x-ui.status-dot>@endif</p>
                            <p class="break-words text-bq-text-muted">{{ $account->nama_pemilik_rekening }}</p>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            @unless ($account->is_default)
                                <form method="POST" action="{{ route('owner.payout-accounts.default', $account->id) }}">@csrf<x-ui.button type="submit">Jadikan utama</x-ui.button></form>
                            @endunless
                            @if ($accountHasPassword)
                            <x-ui.button x-on:click="edit({{ \Illuminate\Support\Js::from($edit) }}, $el)" :aria-label="'Ubah rekening '.$account->bank_kode.' '.$account->masked_number">Ubah</x-ui.button>
                            <x-ui.button variant="ghost" class="text-bq-danger hover:bg-bq-danger-bg" x-on:click="remove({{ $account->id }}, $el)" :aria-label="'Hapus rekening '.$account->bank_kode.' '.$account->masked_number">Hapus</x-ui.button>
                            @endif
                        </div>
                    </li>
                @endforeach
                @if ($canAdd)
                    <li class="border-t border-bq-border">
                        <button type="button" id="payout-account-create" x-on:click="edit(null, $el)" class="flex min-h-16 w-full cursor-pointer items-center gap-4 rounded-b-bq-panel px-4 py-3 text-left hover:bg-bq-background sm:px-5">
                            <span class="grid h-11 min-w-16 shrink-0 place-items-center rounded-bq-control border border-dashed border-bq-selected-border text-bq-primary"><x-owner.icon name="plus" /></span>
                            <span class="min-w-0"><b class="block text-bq-primary">Tambah rekening</b><span class="block text-bq-small text-bq-text-muted">Masih bisa {{ $maxAccounts - $accounts->count() }} lagi.</span></span>
                        </button>
                    </li>
                @endif
            </ul>
            <section class="bq-rows p-4 sm:p-5" aria-labelledby="payout-facts-title">
                <h2 id="payout-facts-title" class="text-bq-section text-bq-ink">Saat Anda mencairkan</h2>
                <p class="mt-1 text-bq-text-muted">Rekening utama terpilih lebih dulu. Anda tetap bisa memilih yang lain.</p>
                <dl class="mt-3 grid gap-2">
                    @foreach (array_filter(['Saldo sekarang' => $rupiah(floor($summary['available'])), 'Paling sedikit' => $rupiah($payoutRules['min']), 'Paling banyak sekali cair' => $payoutRules['cap'] !== null ? $rupiah($payoutRules['cap']) : null]) as $term => $value)
                        <div class="flex justify-between gap-3"><dt class="text-bq-text-muted">{{ $term }}</dt><dd class="bq-num font-semibold text-bq-ink">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                <a class="bq-link mt-2 -mb-2 inline-flex min-h-11 items-center" href="{{ route('owner.payments', ['tab' => 'saldo']) }}">Buka saldo &amp; pencairan</a>
            </section>
        </div>

        <x-owner.dialog id="hapus-rekening" icon="trash" tone="danger" title="Hapus rekening ini?" size="sm" description="Rekening yang dipakai pencairan berjalan tidak bisa dihapus.">
            <div class="mb-4 rounded-bq-control bg-bq-background px-4 py-3"><b class="block text-bq-ink" x-text="names[deleteId]?.[0]"></b><span class="block break-words text-bq-text-muted" x-text="names[deleteId]?.[1]"></span></div>
            <form id="payout-account-delete-form" method="POST" x-bind:action="deleteId ? url(@js(route('owner.payout-accounts.destroy', ['account' => '__ID__'])), deleteId) : ''" class="grid gap-1.5">
                @csrf
                <input type="hidden" name="_method" value="DELETE">
                <input type="hidden" name="_action" value="delete_account">
                <input type="hidden" name="delete_id" x-bind:value="deleteId || ''">
                <label for="delete-password" class="bq-label">Kata sandi akun Anda</label>
                <x-ui.input id="delete-password" type="password" name="current_password" required autocomplete="current-password" />
                @if ($deleting)<x-owner.field-error name="current_password" /><x-owner.field-error name="rekening" />@endif
            </form>
            <x-slot:footer>
                <x-ui.button x-on:click="$dispatch('close-dialog', { id: 'hapus-rekening' })">Batal</x-ui.button>
                <button type="submit" form="payout-account-delete-form" class="bq-btn bq-btn-danger-solid">Hapus rekening</button>
            </x-slot:footer>
        </x-owner.dialog>
    @endif
</div>
