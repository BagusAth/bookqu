{{-- Payout accounts (D-004): one card each, the primary one outlined. Adding, changing and deleting ask for the password. --}}
@php
    $canAdd = $accounts->count() < $maxAccounts;
    $deleting = old('_action') === 'delete_account' && $errors->has('current_password');
    $blank = ['id' => null, 'bank_kode' => '', 'nomor_rekening' => '', 'nama_pemilik_rekening' => ''];
    $refused = old('_action') === 'save_account' && $errors->hasAny(['bank_kode', 'nomor_rekening', 'nama_pemilik_rekening', 'current_password']);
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
    x-on:edit-payout-account.window="edit(null, $event.detail.trigger)"
    @if ($deleting) x-init="$nextTick(() => remove(deleteId, null))" @endif
>
    <x-owner.inline-form id="rekening-form" title="Tambah rekening" title-expr="account.id ? 'Ubah rekening' : 'Tambah rekening'" description="Uang dari BookQu ditransfer ke sini." :initially-open="$refused">
        <form id="payout-account-form" method="POST" x-bind:action="account.id ? url(@js(route('owner.payout-accounts.update', ['account' => '__ID__'])), account.id) : @js(route('owner.payout-accounts.store'))" class="grid max-w-xl grid-cols-[minmax(0,1fr)] gap-4">
            @csrf
            <input type="hidden" name="_method" value="PUT" x-bind:disabled="!account.id">
            <input type="hidden" name="_action" value="save_account">
            <input type="hidden" name="account_id" x-bind:value="account.id || ''">
            {{-- The number and holder are never kept in the session (bootstrap/app.php), so a refused form asks for them again. --}}
            @if ($refused)<x-ui.banner title="Ketik ulang nomor dan nama pemilik" description="Keduanya sengaja tidak kami simpan saat isian ditolak." />@endif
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
            <div class="grid gap-1.5 border-t border-bq-border pt-4">
                <label for="account-password" class="bq-label">Kata sandi akun Anda</label>
                <x-ui.input id="account-password" type="password" name="current_password" required autocomplete="current-password" />
                <p class="bq-hint">Untuk memastikan ini benar Anda.</p>
                @if ($refused)<x-owner.field-error name="current_password" />@endif
            </div>
        </form>
        <x-slot:footer>
            <x-ui.button x-on:click="hide()">Batal</x-ui.button>
            <x-ui.button type="submit" form="payout-account-form" variant="primary">Simpan rekening</x-ui.button>
        </x-slot:footer>
    </x-owner.inline-form>

    @if ($accounts->isEmpty())
        <x-owner.first-time scene="rapat" title="Belum ada rekening" description="Tambahkan rekening bank supaya saldo bisa dicairkan. Anda bisa menyimpan sampai {{ $maxAccounts }} rekening.">
            <x-slot:action><x-ui.button variant="primary" icon="plus" id="payout-account-create" x-on:click="edit(null, $el)">Tambah rekening</x-ui.button></x-slot:action>
        </x-owner.first-time>
    @else
        <div class="grid grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:grid-cols-2">
            @foreach ($accounts as $account)
                @php $edit = ['id' => $account->id, 'bank_kode' => $account->bank_kode, 'nomor_rekening' => $account->nomor_rekening, 'nama_pemilik_rekening' => $account->nama_pemilik_rekening]; @endphp
                <article @class(['bq-rows flex flex-col p-5', 'ring-2 ring-bq-primary ring-inset' => $account->is_default]) aria-label="{{ $account->bank_nama }} {{ $account->masked_number }}">
                    <div class="flex items-center justify-between gap-3">
                        <span @class(['grid h-9 min-w-14 place-items-center rounded-lg px-2.5 font-bold', 'bg-bq-primary text-white' => $account->is_default, 'bg-bq-primary-light text-bq-primary' => ! $account->is_default])>{{ $account->bank_kode }}</span>
                        @if ($account->is_default)<x-ui.status-dot tone="success">Utama</x-ui.status-dot>@endif
                    </div>
                    <p class="bq-num mt-4 text-2xl font-bold text-bq-ink">{{ $account->masked_number }}</p>
                    <p class="break-words text-bq-text-muted">{{ $account->nama_pemilik_rekening }}</p>
                    <div class="mt-auto flex flex-wrap gap-2 pt-4">
                        @unless ($account->is_default)
                            <form method="POST" action="{{ route('owner.payout-accounts.default', $account->id) }}">@csrf<x-ui.button type="submit">Jadikan utama</x-ui.button></form>
                        @endunless
                        <x-ui.button x-on:click="edit({{ \Illuminate\Support\Js::from($edit) }}, $el)">Ubah</x-ui.button>
                        <x-ui.button class="text-bq-danger" x-on:click="remove({{ $account->id }}, $el)">Hapus</x-ui.button>
                    </div>
                </article>
            @endforeach
            @if ($canAdd)
                <button type="button" x-on:click="edit(null, $el)" class="grid min-h-40 cursor-pointer place-items-center content-center gap-2 rounded-bq-panel border border-dashed border-bq-selected-border font-semibold text-bq-primary hover:bg-bq-primary-light"><x-owner.icon name="plus" />Tambah rekening</button>
            @endif
        </div>

        <x-owner.dialog id="hapus-rekening" title="Hapus rekening ini?" size="sm" description="Rekening yang dipakai pencairan berjalan tidak bisa dihapus.">
            <div class="mb-4 rounded-bq-control bg-bq-background px-4 py-3"><b class="block text-bq-ink" x-text="names[deleteId]?.[0]"></b><span class="block break-words text-bq-text-muted" x-text="names[deleteId]?.[1]"></span></div>
            <form id="payout-account-delete-form" method="POST" x-bind:action="deleteId ? url(@js(route('owner.payout-accounts.destroy', ['account' => '__ID__'])), deleteId) : ''" class="grid gap-1.5">
                @csrf
                <input type="hidden" name="_method" value="DELETE">
                <input type="hidden" name="_action" value="delete_account">
                <input type="hidden" name="delete_id" x-bind:value="deleteId || ''">
                <label for="delete-password" class="bq-label">Kata sandi akun Anda</label>
                <x-ui.input id="delete-password" type="password" name="current_password" required autocomplete="current-password" />
                @if ($deleting)<x-owner.field-error name="current_password" />@endif
            </form>
            <x-slot:footer>
                <x-ui.button x-on:click="$dispatch('close-dialog', { id: 'hapus-rekening' })">Batal</x-ui.button>
                <button type="submit" form="payout-account-delete-form" class="bq-btn bq-btn-danger-solid">Hapus rekening</button>
            </x-slot:footer>
        </x-owner.dialog>
    @endif
</div>
