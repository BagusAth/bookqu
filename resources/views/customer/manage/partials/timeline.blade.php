{{-- What happened and what is still to come for this reservation, prepared by GetCustomerManagementPage. --}}
<section aria-labelledby="judul-riwayat" class="sf-card p-[18px] md:p-6">
    <h2 id="judul-riwayat" class="text-lg font-bold">Perjalanan reservasi</h2>
    @if ($history === [])
        <p class="mt-2 text-sm text-sf-muted">Belum ada perubahan yang tercatat.</p>
    @else
        <ol class="sf-steps mt-4">
            @foreach ($history as $entry)
                <li data-state="{{ $entry['state'] }}">
                    <span class="sf-steps-dot"><x-customer.icon :name="match ($entry['state']) { 'done' => 'check', 'due' => 'clock', 'ended' => 'x', default => 'calendar' }" :size="14" :stroke="2.4" /></span>
                    <div class="min-w-0">
                        <p class="sf-num text-[13px] text-sf-muted">{{ $entry['at'] }} WIB</p>
                        <p class="text-[15px] font-bold leading-5">{{ $entry['label'] }}</p>
                        @if ($entry['detail'])
                            <p class="mt-0.5 text-[13px] text-sf-muted">{{ $entry['detail'] }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</section>
