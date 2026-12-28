{{-- What the owner can do with one plan of the comparison: see what a lower one changes, or choose it. --}}
@if ($paket['changes'] !== [])
    <x-ui.button class="max-w-full" x-on:click="$dispatch('open-dialog', { id: 'pindah-{{ $paket['key'] }}', trigger: $el })">Lihat yang berubah</x-ui.button>
@elseif ($paket['action'] !== null && ! $paket['isCurrent'])
    <x-ui.button class="max-w-full" :variant="$paket['key'] === $mainPlan ? 'primary' : 'secondary'" :href="route('owner.checkout', $paket['planId'])">{{ $paket['action'] }}</x-ui.button>
@endif
