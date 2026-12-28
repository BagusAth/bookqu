@php
    $locked = $availableRoles === [];
    $onlyOwner = $members->count() <= 1 && $invitations->isEmpty();
@endphp

@if ($locked && $onlyOwner)
    <x-owner.upgrade-prompt stage feature="Akun tim" plan="Basic+" title="Biarkan kasir mencatat sendiri" description="Jadi Anda tidak perlu berbagi kata sandi." :points="['2 akun Kasir di Basic+', 'Kasir dan Manajer tanpa batas di Premium', 'Terlihat siapa mengerjakan apa']" />
@else
    @if ($locked)
        <x-owner.upgrade-prompt feature="Akun tim" plan="Basic+" description="Anggota di bawah tetap tersimpan dan bisa masuk lagi begitu paketnya aktif." />
    @elseif ($seatLimit !== 0)
        <x-owner.inline-form id="undang" icon="mail" title="Undang anggota" description="Kami kirim link ke emailnya. Mereka membuat kata sandi sendiri." reopen-for="undang">
            <form method="POST" action="{{ route('owner.team.invite') }}" id="form-undang" x-data="{ sending: false }" x-on:submit="sending = true" class="grid items-start gap-4 @3xl/page:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] @3xl/page:gap-6">
                @csrf
                <input type="hidden" name="_form" value="undang">
                <x-ui.field label="Email" for="invite-email" name="email" form="undang"><x-ui.input id="invite-email" name="email" type="email" maxlength="100" :value="old('email')" required autocomplete="off" /></x-ui.field>
                <fieldset>
                    <legend class="bq-label mb-1.5">Peran</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($availableRoles as $value => $label)
                            <x-ui.radio-card name="role" :value="$value" :label="$label" :description="$roleSummaries[$value]" :checked="old('role', array_key_first($availableRoles)) === $value" required />
                        @endforeach
                    </div>
                    <x-owner.field-error name="role" form="undang" />
                </fieldset>
            </form>
            <x-slot:footer><x-ui.button x-on:click="hide()">Batal</x-ui.button><x-ui.button type="submit" form="form-undang" variant="primary">Kirim undangan</x-ui.button></x-slot:footer>
        </x-owner.inline-form>
    @endif

    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] @4xl/page:grid-rows-[auto_1fr]">
        <section class="bq-rows overflow-clip" aria-label="Yang bisa masuk ke akun ini">
            <x-ui.panel-head title="Yang bisa masuk ke akun ini" icon="customers" tone="brand"
                :description="$members->count().' orang, termasuk Anda. '.($seatLimit === null ? 'Akun tim di paket Anda tanpa batas.' : $seatUsage.' dari '.$seatLimit.' akun tim terpakai.')">
                <x-slot:aside>@if (! $locked && $seatLimit !== 0)<x-ui.button variant="primary" icon="plus" x-data="{ away: {{ \Illuminate\Support\Js::from(request()->query('buka') === 'undang' || old('_form') === 'undang') }} }" x-show="! away" x-on:open-dialog.window="if ($event.detail.id === 'undang') away = true" x-on:dialog-closed.window="if ($event.detail.id === 'undang') away = false" x-on:click="$dispatch('open-dialog', { id: 'undang', trigger: $el })">Undang anggota</x-ui.button>@endif</x-slot:aside>
            </x-ui.panel-head>
            <ul>
                @foreach ($members as $member)
                    @php $isOwner = \App\Domain\Team\TenantPermission::isOwnerRole($member->role); $name = $member->user?->namalengkap ?? 'Akun dihapus'; @endphp
                    <li class="bq-row flex-wrap">
                        <x-ui.avatar :name="$name" />
                        <div class="min-w-0 flex-1 basis-40"><b class="block truncate text-bq-ink" title="{{ $name }}">{{ $name }}</b><span class="block truncate text-bq-small text-bq-text-muted" title="{{ $member->user?->email }}">{{ $member->iduser === $accountUser?->id ? 'Anda' : $member->user?->email }}</span>
                            @if (in_array($member->id, $pausedMemberIds, true))<x-ui.status-dot tone="warning">Dijeda, di luar paket</x-ui.status-dot>@endif</div>
                        @if ($isOwner)
                            <b class="text-bq-ink">Pemilik</b>
                        @else
                            <div class="flex gap-1.5" role="group" aria-label="Peran {{ $name }}">
                                @foreach (\App\Domain\Team\TenantPermission::teamRoles() as $value)
                                    @php $roleLabel = \App\Domain\Team\TenantPermission::label($value); @endphp
                                    @if ($member->role === $value)
                                        <span class="bq-chip cursor-default bq-chip-on" aria-current="true">{{ $roleLabel }}</span>
                                    @elseif (isset($availableRoles[$value]))
                                        <form method="POST" action="{{ route('owner.team.change', $member->id) }}" id="team-role-{{ $member->id }}-{{ $value }}" x-data>
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="role" value="{{ $value }}">
                                            <button type="button" class="bq-chip text-bq-text-muted" aria-label="Jadikan {{ $name }} {{ $roleLabel }}"
                                                x-on:click="$dispatch('open-confirm', { title: {{ \Illuminate\Support\Js::from('Jadikan '.$name.' '.$roleLabel.'?') }}, message: {{ \Illuminate\Support\Js::from($roleSummaries[$value].' Berlaku langsung.') }}, formId: 'team-role-{{ $member->id }}-{{ $value }}', confirmText: {{ \Illuminate\Support\Js::from('Jadikan '.$roleLabel) }}, tone: 'primary', icon: 'user', trigger: $el })">{{ $roleLabel }}</button>
                                        </form>
                                    @endif
                                @endforeach
                            </div>
                            <form method="POST" action="{{ route('owner.team.revoke', $member->id) }}" id="team-revoke-{{ $member->id }}" x-data>
                                @csrf @method('DELETE')
                                <x-ui.button variant="ghost" class="px-3 text-bq-danger hover:bg-bq-danger-bg" x-on:click="$dispatch('open-confirm', { title: {{ \Illuminate\Support\Js::from('Cabut akses '.$name.'?') }}, icon: 'user', message: 'Anggota ini langsung keluar dan tidak bisa masuk lagi ke bisnis Anda. Catatan pekerjaannya tetap ada.', detail: {{ \Illuminate\Support\Js::from('Peran sekarang: '.\App\Domain\Team\TenantPermission::label($member->role)) }}, formId: 'team-revoke-{{ $member->id }}', confirmText: 'Cabut akses', tone: 'danger', trigger: $el })">Cabut akses</x-ui.button>
                            </form>
                        @endif
                    </li>
                @endforeach
                @foreach ($invitations as $invitation)
                    <li class="bq-row flex-wrap">
                        <span class="grid size-10 shrink-0 place-items-center rounded-bq-control border border-dashed border-bq-warning-dot text-bq-warning" aria-hidden="true"><x-owner.icon name="clock" /></span>
                        <div class="min-w-0 flex-1 basis-40"><b class="block truncate text-bq-ink" title="{{ $invitation->email }}">{{ $invitation->email }}</b><span class="text-bq-small text-bq-text-muted">Diundang sebagai {{ \App\Domain\Team\TenantPermission::label($invitation->role) }}, belum diterima. Berlaku sampai {{ \Carbon\Carbon::parse($invitation->expires_at)->locale('id')->translatedFormat('j M') }}.</span></div>
                        <form method="POST" action="{{ route('owner.team.invitation-revoke', $invitation->id) }}" id="team-invite-revoke-{{ $invitation->id }}" x-data>
                            @csrf @method('DELETE')
                            <x-ui.button x-on:click="$dispatch('open-confirm', { title: 'Batalkan undangan?', icon: 'user', message: 'Link yang sudah dikirim tidak bisa dipakai lagi.', detail: {{ \Illuminate\Support\Js::from($invitation->email) }}, formId: 'team-invite-revoke-{{ $invitation->id }}', confirmText: 'Batalkan undangan', cancelText: 'Kembali', tone: 'danger', trigger: $el })">Batalkan undangan</x-ui.button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="bq-rows overflow-clip @4xl/page:row-span-2" aria-label="Beda perannya">
            <x-ui.panel-head title="Beda perannya" icon="lock" />
            <div class="px-4 pt-1 pb-3 sm:px-5"><table class="w-full">
                <thead><tr class="text-bq-small text-bq-text-muted"><th class="text-left font-medium"><span class="sr-only">Pekerjaan</span></th>@foreach ($roleTable['roles'] as $label)<th scope="col" class="w-18 py-2 text-center font-medium">{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($roleTable['rows'] as $label => $cells)
                        <tr class="border-t border-bq-border"><th scope="row" class="py-2.5 pr-2 text-left font-medium text-bq-text">{{ $label }}</th>@foreach ($cells as $allowed)<td class="text-center">@if ($allowed)<x-owner.icon name="check" class="mx-auto size-5 text-bq-success" /><span class="sr-only">Boleh</span>@else<span class="text-bq-text-muted">Tidak</span>@endif</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table></div>
        </section>

        <section class="bq-rows overflow-clip" aria-label="Riwayat aktivitas">
            <x-ui.panel-head title="Riwayat aktivitas" description="Siapa mengubah apa" icon="clock" />
            <div class="p-4 sm:p-5">
            @if ($activity->isEmpty())
                <p class="text-bq-text-muted">Belum ada yang tercatat. Perubahan yang dibuat anggota tim muncul di sini.</p>
            @else
                <ol class="grid grid-cols-[minmax(0,1fr)]">
                    @foreach ($activityGroups as ['entry' => $entry, 'times' => $times])
                        <li class="relative pb-4 pl-6 last:pb-0 before:absolute before:top-1.5 before:left-0 before:size-2.5 before:rounded-full before:bg-bq-selected-border not-last:after:absolute not-last:after:top-4 not-last:after:bottom-0 not-last:after:left-1 not-last:after:w-0.5 not-last:after:bg-bq-border">
                            <b class="block text-bq-ink">{{ $entry->label }}@if ($times > 1)<span class="font-medium text-bq-text-muted">, {{ $times }} kali</span>@endif</b>
                            <span class="text-bq-small text-bq-text-muted">{{ $entry->actor_name ?? 'Akun tidak tersedia' }}, {{ \App\Domain\Team\TenantPermission::isOwnerRole($entry->role) ? 'Pemilik' : \App\Domain\Team\TenantPermission::label($entry->role) }}, {{ $entry->local_time }}</span>
                        </li>
                    @endforeach
                </ol>
                <x-ui.pager :paginator="$activity" noun="aktivitas" class="mt-4" />
            @endif
            </div>
        </section>
    </div>
@endif
