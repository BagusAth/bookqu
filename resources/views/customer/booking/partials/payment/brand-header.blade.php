{{-- Header of the payment, status, manage and invoice pages (design A §7.4–§7.8): logo, business name, title, help. --}}
<x-customer.step-header :pattern="$branding['pattern']" :title="$title ?? 'Selesaikan pembayaran'" :business="$tenant->namabisnis" :home-url="$storefrontUrl ?? null" :logo="$businessLogo ?? null"
    :initials="$businessInitials ?? 'BQ'" :wa-url="$merchantWaUrl ?? null" :back-url="$backUrl ?? null" :back-label="$backLabel ?? 'Kembali'" :meta="$meta ?? null" width="{{ $width ?? 'max-w-[1120px]' }}" />
