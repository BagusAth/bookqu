@php
    // The owner is the one others are told to ask, so for them the way on is the plan.
    $member = request()->attributes->get('tenant_member');
    $isBusinessOwner = $member instanceof \App\Models\TenantMember && \App\Domain\Team\TenantPermission::isOwnerRole((string) $member->role);
@endphp
@extends(request()->is('owner', 'owner/*', 'admin', 'admin/*') ? 'errors.owner' : 'errors.customer', [
    'code' => 403,
    'title' => $isBusinessOwner ? 'Tidak bisa dibuka' : 'Tidak punya akses',
    'owner' => true,
    'picture' => 'podcast',
    'description' => $isBusinessOwner
        ? 'Halaman atau tindakan ini tidak termasuk paket Anda. Lihat isi tiap paket di Paket & Tagihan.'
        : 'Akun Anda tidak bisa membuka halaman ini atau menjalankan tindakan ini. Minta pemilik bisnis bila Anda memerlukannya.',
    'next' => $isBusinessOwner ? ['label' => 'Buka Paket & Tagihan', 'url' => route('owner.subscription')] : null,
])

@section('title', $isBusinessOwner ? 'Tidak bisa dibuka' : 'Tidak punya akses')
