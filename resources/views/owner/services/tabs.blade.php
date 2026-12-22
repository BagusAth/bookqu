<x-owner.tabs :tabs="['layanan' => 'Layanan', 'kategori' => 'Kategori', 'staf' => 'Staf'] + (($showAddOns ?? false) ? ['add-ons' => 'Tambahan'] : [])"
    :active="$active" :counts="$tabCounts ?? []" label="Bagian halaman Layanan" />
