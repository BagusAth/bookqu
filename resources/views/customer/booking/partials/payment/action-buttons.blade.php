<button type="button" class="inline-flex min-h-11 items-center gap-1.5 px-1 text-sm font-semibold text-sf-muted hover:text-sf-text hover:underline"
    x-data x-on:click="$dispatch('open-confirm', { title: 'Batalkan pesanan?', message: 'Jadwal yang ditahan akan dilepas. Pilih jadwal lagi untuk memesan kembali.', formId: 'customer-cancel-payment', confirmText: 'Batalkan pesanan', cancelText: 'Kembali', trigger: $el })">
    <x-customer.icon name="x" :size="16" :stroke="2" />Batalkan pesanan
</button>
