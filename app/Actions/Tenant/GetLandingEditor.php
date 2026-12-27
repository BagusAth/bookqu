<?php

declare(strict_types=1);

namespace App\Actions\Tenant;

use App\Domain\Landing\LandingDesign;
use App\Domain\Tenant\CustomDomain;
use App\Models\Asset;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantLandingPage;
use App\Models\Voucher;
use App\Support\LandingCopy;
use App\Support\LandingPalette;
use App\Support\Rupiah;
use App\Support\StorefrontBranding;
use App\Support\TenantContext;

/**
 * What the landing page editor needs (D-036, owner-portal.md §8.9): the draft with its state, the choices, the
 * ready-made texts and the records of the business that can be picked. Every save answers with the same state.
 */
class GetLandingEditor
{
    /** What a section without data needs, and the owner page that has it. */
    private const array EMPTY_NOTES = [
        'services' => ['Belum ada layanan aktif.', 'owner.services', 'Buka Layanan'],
        'about' => ['Tulis cerita singkat bisnis Anda supaya bagian ini tampil.', null, null],
        'gallery' => ['Belum ada foto. Pilih atau unggah foto di bagian ini.', null, null],
        'hours' => ['Jam buka belum diatur.', 'owner.schedule', 'Atur jadwal'],
        'reviews' => ['Bagian ini tampil sendiri setelah ada ulasan dengan komentar.', null, null],
        'team' => ['Belum ada anggota tim yang bisa dipilih pelanggan.', 'owner.team.index', 'Buka Tim'],
        'promo' => ['Pilih promo yang masih berlaku supaya bagian ini tampil.', null, null],
        'faq' => ['Isi minimal satu pertanyaan dan jawabannya.', null, null],
        'location' => ['Alamat dan nomor WhatsApp belum diisi.', 'owner.settings', 'Isi profil bisnis'],
        'free' => ['Isi judul atau cerita supaya bagian ini tampil.', null, null],
    ];

    public function __construct(private GetLandingPage $getLandingPage, private TenantContext $tenantContext) {}

    /** @return array<string, mixed> */
    public function execute(Tenant $tenant): array
    {
        return $this->tenantContext->run((int) $tenant->id, fn (): array => $this->state($tenant) + [
            'domain' => self::domain($tenant),
            'defaults' => LandingCopy::for($tenant),
            'firstTemplate' => SaveLandingPage::firstDesign($tenant)['template'],
            'brandColor' => strtoupper(StorefrontBranding::for($tenant)['color']),
            'palettes' => LandingPalette::PALETTES,
            'templates' => LandingDesign::TEMPLATES,
            'fonts' => LandingDesign::FONTS,
            'fontsUrl' => GetLandingPage::fontsUrl(LandingDesign::FONTS),
            'corners' => LandingDesign::CORNERS,
            'buttons' => LandingDesign::BUTTONS,
            'tones' => LandingDesign::TONES,
            'types' => LandingDesign::SECTIONS,
            'texts' => LandingDesign::TEXTS,
            'pairs' => LandingDesign::PAIRS,
            'imageLimits' => LandingDesign::IMAGES,
            'maxFree' => LandingDesign::MAX_FREE_SECTIONS,
            'maxQuestions' => LandingDesign::MAX_QUESTIONS,
            'maxServices' => LandingDesign::MAX_SERVICES,
            'images' => Asset::query()->where('idtenant', $tenant->id)->latest()->latest('id')->get()
                ->filter(fn (Asset $asset): bool => $asset->isImage())->map(self::image(...))->values()->all(),
            'services' => Service::query()->where('idtenant', $tenant->id)->where('is_active', true)
                ->orderByDesc('is_popular')->orderBy('namalayanan')->orderBy('id')->get()
                ->map(fn (Service $service): array => ['id' => (int) $service->id, 'name' => (string) $service->namalayanan, 'price' => Rupiah::format($service->harga)])->all(),
            'vouchers' => Voucher::query()->where('idtenant', $tenant->id)->latest('id')->get()
                ->filter(fn (Voucher $voucher): bool => $voucher->isValid((float) $voucher->min_spending))
                ->map(fn (Voucher $voucher): array => ['id' => (int) $voucher->id] + GetLandingPage::describe($voucher))->values()->all(),
            'emptyNotes' => array_map(fn (array $note): array => [
                'text' => $note[0], 'url' => $note[1] === null ? null : route($note[1]), 'label' => $note[2],
            ], self::EMPTY_NOTES),
        ]);
    }

    /**
     * The draft as saved, how it relates to the public page, and the page itself.
     *
     * @return array<string, mixed>
     */
    public function state(Tenant $tenant): array
    {
        $landing = TenantLandingPage::query()->where('idtenant', $tenant->id)->first();
        $design = LandingDesign::normalize($landing->draft ?? SaveLandingPage::firstDesign($tenant));
        $page = $this->getLandingPage->present($tenant, $design);

        return [
            'design' => $design,
            'revision' => $landing->revision ?? 0,
            'published' => $landing?->published_at !== null,
            'publishedAt' => $landing?->published_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i'),
            // Compared after normalize(): MySQL may give the keys of a JSON column back in another order.
            'hasChanges' => $landing?->published_at !== null && $landing->published !== null && LandingDesign::normalize($landing->published) !== $design,
            'colors' => $page['colors'],
            'empty' => $page['empty'],
            'html' => view('customer.landing', ['tenant' => $tenant, 'landing' => $page, 'editing' => true])->render(),
        ];
    }

    /** @return array{name: string, connected: bool} */
    public static function domain(Tenant $tenant): array
    {
        return ['name' => (string) $tenant->custom_domain, 'connected' => $tenant->custom_domain_status === CustomDomain::STATUS_CONNECTED && filled($tenant->custom_domain)];
    }

    /** @return array{id: int, url: string, alt: string} */
    public static function image(Asset $asset): array
    {
        return ['id' => (int) $asset->id, 'url' => $asset->url, 'alt' => (string) $asset->title];
    }
}
