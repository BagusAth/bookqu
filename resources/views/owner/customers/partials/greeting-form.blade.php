{{-- "Sapa": choose how to start, write in the bubble, then open WhatsApp. Nothing is sent from here. --}}
@php $icons = ['Apa kabar' => 'customers', 'Tawarkan promo' => 'tag', 'Kabari jam kosong' => 'clock']; @endphp

<x-owner.inline-form as="li" :id="$formId" icon="whatsapp" :title="'Sapa '.$name" description="Pesan dibuka di WhatsApp Anda, tidak ada yang terkirim otomatis." class="col-span-full">
    <div x-data="{ message: {{ \Illuminate\Support\Js::from($customer->greetings[0]['text'] ?? '') }}, starts: {{ \Illuminate\Support\Js::from(array_column($customer->greetings, 'text')) }} }">
        <div @class(['grid grid-cols-[minmax(0,1fr)] gap-4', '@3xl/page:grid-cols-[17rem_minmax(0,1fr)] @3xl/page:gap-6' => count($customer->greetings) > 1])>
            @if (count($customer->greetings) > 1)
                <div role="group" aria-label="Mulai dari">
                    <p class="bq-label mb-1.5">Mulai dari</p>
                    <div class="grid gap-2">
                        @foreach ($customer->greetings as $greeting)
                            <button type="button" x-on:click="message = starts[{{ $loop->index }}]" x-bind:aria-pressed="message === starts[{{ $loop->index }}]"
                                class="group flex min-h-13 cursor-pointer items-center gap-3 rounded-bq-control border border-bq-border-strong bg-bq-surface p-2 pr-3.5 text-left font-semibold text-bq-ink hover:bg-bq-primary-light aria-pressed:border-transparent aria-pressed:bq-selected">
                                <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-bq-small bg-bq-surface-2 group-aria-pressed:bg-bq-surface"><x-owner.icon :name="$icons[$greeting['label']] ?? 'mail'" class="size-4.5" /></span>
                                <span class="flex-1">{{ $greeting['label'] }}</span>
                                <x-owner.icon name="check" class="size-4.5 opacity-0 group-aria-pressed:opacity-100" />
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="grid min-w-0 content-start gap-1.5">
                <label for="{{ $formId }}-text" class="bq-label">Pesan, ubah sesuai gaya Anda</label>
                <div class="rounded-bq-panel bg-bq-success-bg p-3 sm:p-4">
                    <div class="mb-3 flex min-w-0 items-center gap-2.5"><x-ui.avatar :name="$name" class="size-9!" /><p class="min-w-0 text-bq-ink"><b class="block truncate" title="{{ $name }}">{{ $name }}</b><span class="bq-num block text-bq-small">{{ $customer->phone }}</span></p></div>
                    <textarea id="{{ $formId }}-text" rows="4" x-model="message" class="bq-input block field-sizing-content min-h-28 w-full rounded-tl-bq-tiny border-transparent shadow-bq-card"></textarea>
                </div>
            </div>
        </div>
        <div class="bq-inline-footer -mx-4 mt-5 -mb-5 sm:-mx-6">
            <x-ui.button x-on:click="hide()">Batal</x-ui.button>
            <x-ui.button variant="primary" :href="$customer->whatsapp_url" target="_blank" rel="noopener" icon="whatsapp" x-bind:href="{{ \Illuminate\Support\Js::from($customer->whatsapp_url) }} + '?text=' + encodeURIComponent(message)">Buka WhatsApp</x-ui.button>
        </div>
    </div>
</x-owner.inline-form>
