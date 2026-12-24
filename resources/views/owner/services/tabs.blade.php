<x-owner.tabs :tabs="['layanan' => 'Layanan', 'kategori' => 'Kategori'] + (($showAddOns ?? false) ? ['add-ons' => 'Tambahan'] : []) + ['staf' => 'Staf']"
    :active="$active" :counts="$tabCounts ?? []" label="Bagian halaman Layanan" />
