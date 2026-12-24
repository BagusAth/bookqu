{{-- What is being bought: plan, period and price. `lines` is [label => amount]; the slot-like `button` follows the total. --}}
<div class="flex items-start justify-between gap-3">
    <div><h2 class="text-bq-section text-bq-ink">Paket {{ \App\Domain\Subscription\PlanCapability::label($plan->namapaket) }}</h2><p class="text-bq-text-muted" @isset($periodLabel) data-checkout-period @endisset>{{ $periodLabel ?? '1 bulan' }}</p></div>
    @if (config('plans.'.$plan->namapaket.'.recommended'))<span class="rounded-full bg-bq-surface px-3 py-1 text-bq-small font-bold text-bq-primary">Disarankan</span>@endif
</div>
<dl class="mt-4 grid gap-2">
    @foreach ($lines as $term => $amount)<div class="flex justify-between gap-3"><dt>{{ $term }}</dt><dd class="bq-num font-semibold text-bq-ink">{{ \App\Support\Rupiah::format($amount) }}</dd></div>@endforeach
    <div class="mt-1 flex items-baseline justify-between gap-3 border-t-2 border-dashed border-bq-selected-border pt-3"><dt class="font-bold text-bq-ink">Total</dt><dd class="bq-num text-3xl font-bold text-bq-ink">{{ \App\Support\Rupiah::format($total) }}</dd></div>
</dl>
