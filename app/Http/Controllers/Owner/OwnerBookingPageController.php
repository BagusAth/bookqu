<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Actions\Media\DeleteMediaAsset;
use App\Actions\Media\StoreMediaAsset;
use App\Actions\Tenant\BuildBookingQr;
use App\Actions\Tenant\CheckCustomDomain;
use App\Actions\Tenant\GetBookingPageData;
use App\Actions\Tenant\GetBookingPoster;
use App\Actions\Tenant\GetLandingEditor;
use App\Actions\Tenant\GetLandingPage;
use App\Actions\Tenant\LandingDraftOutdated;
use App\Actions\Tenant\SaveLandingPage;
use App\Actions\Tenant\UpdateAppearanceSettings;
use App\Actions\Tenant\UpdateCustomDomain;
use App\Domain\Tenant\CustomDomain;
use App\Http\Controllers\Controller;
use App\Http\Requests\Media\StoreMediaAssetRequest;
use App\Http\Requests\Tenant\SaveLandingPageRequest;
use App\Http\Requests\Tenant\UpdateAppearanceRequest;
use App\Http\Requests\Tenant\UpdateCustomDomainRequest;
use App\Models\Tenant;
use App\Support\StorefrontBranding;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman Booking (BQ-142, owner-portal.md §8.9). Pemilik and Manajer through `booking-page.manage`;
 * behind the `booking-page` module until it is released (ADR-0021). Landing page and own domain
 * (BQ-154) need Pro, enforced by `subscription:landing-page` on their routes (AC-HBK-03).
 */
class OwnerBookingPageController extends Controller
{
    use ResolvesOwnerTenant;

    public function index(Request $request, GetBookingPageData $getBookingPageData): View
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');

        return view('owner.booking-page', $getBookingPageData->execute(
            $tenant,
            is_string($request->query('section')) ? $request->query('section') : null,
        ) + ['tenant' => $tenant]);
    }

    public function updateAppearance(UpdateAppearanceRequest $request, UpdateAppearanceSettings $updateAppearanceSettings): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $updateAppearanceSettings->execute($tenant, $request->validated());

        return redirect()->route('owner.booking-page', ['section' => 'tampilan'])->with('sukses', 'Tampilan halaman booking disimpan.');
    }

    /** The storefront colours for a brand colour that is not saved yet, for the preview in Tampilan. */
    public function previewColors(Request $request): JsonResponse
    {
        $color = (string) $request->validate(['color' => ['required', 'string', 'regex:'.StorefrontBranding::COLOR_PATTERN]])['color'];

        return response()->json([
            'style' => StorefrontBranding::colorStyle(StorefrontBranding::for(new Tenant(['theme_color' => $color]))),
            'note' => StorefrontBranding::colorNote($color),
        ]);
    }

    /**
     * The QR code of the current booking link, as an SVG download (AC-HBK-02).
     */
    public function qr(BuildBookingQr $buildBookingQr): StreamedResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $svg = $buildBookingQr->svg($tenant);

        return response()->streamDownload(fn () => print ($svg), 'qr-'.Str::slug((string) $tenant->slug).'.svg', ['Content-Type' => 'image/svg+xml']);
    }

    /**
     * A printable poster with the QR code and the business name (FR-PUBLIC-006).
     */
    public function poster(BuildBookingQr $buildBookingQr, GetBookingPoster $getBookingPoster): View
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');

        return view('owner.booking-page-poster', [
            'tenant' => $tenant,
            'link' => $buildBookingQr->link($tenant),
            'qrSvg' => $buildBookingQr->svg($tenant),
        ] + $getBookingPoster->execute($tenant));
    }

    public function storeMedia(StoreMediaAssetRequest $request, StoreMediaAsset $storeMediaAsset): RedirectResponse|JsonResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $validated = $request->validated();
        $asset = $storeMediaAsset->execute($tenant, $request->file('file'), $validated['title'] ?? null, $validated['category'] ?? null);
        if ($request->expectsJson()) {
            return response()->json(GetLandingEditor::image($asset), 201);
        }

        return redirect()->route('owner.booking-page', ['section' => 'galeri'])->with('sukses', 'Gambar "'.$asset->title.'" ditambahkan ke galeri.');
    }

    public function destroyMedia(Request $request, int $asset, DeleteMediaAsset $deleteMediaAsset): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $title = $deleteMediaAsset->execute($tenant, $asset, $request->boolean('confirm'));

        return redirect()->route('owner.booking-page', ['section' => 'galeri'])->with('sukses', 'Gambar "'.$title.'" dihapus.');
    }

    /**
     * The landing page editor (D-036, FR-PUBLIC-007).
     */
    public function editLanding(GetLandingEditor $getLandingEditor): View
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');

        return view('owner.landing-editor', ['tenant' => $tenant, 'editor' => $getLandingEditor->execute($tenant)]);
    }

    /**
     * One change from the editor: save the draft, publish it for the business's own domain (D-035), hide it, or go back.
     */
    public function saveLanding(SaveLandingPageRequest $request, SaveLandingPage $saveLandingPage, GetLandingEditor $getLandingEditor): JsonResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $action = (string) $request->validated('action');
        try {
            $saveLandingPage->execute($tenant, $action, $request->design(), (int) $request->validated('revision'));
        } catch (LandingDraftOutdated) {
            return response()->json(['message' => 'Halaman ini sudah diubah di tempat lain. Muat ulang untuk melanjutkan dari versi terbaru.'], 409);
        }

        $domain = GetLandingEditor::domain($tenant);

        return response()->json($getLandingEditor->state($tenant) + ['message' => match ($action) {
            'publish' => $domain['connected'] ? 'Halaman depan diterbitkan di '.$domain['name'].'.' : 'Halaman depan diterbitkan. Hubungkan domain sendiri supaya pelanggan bisa melihatnya.',
            'unpublish' => $domain['connected'] ? 'Halaman depan disembunyikan. '.$domain['name'].' sekarang membuka halaman booking.' : 'Halaman depan disembunyikan.',
            'discard' => 'Kembali ke versi yang terbit.',
            'reset' => 'Halaman depan dimulai dari awal.',
            default => null,
        }]);
    }

    /**
     * The saved draft as customers would see it; `template` tries another template without saving it.
     */
    public function previewLanding(Request $request, GetLandingPage $getLandingPage): Response
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $template = $request->query('template');
        $isFrame = $request->boolean('frame');

        return response()->view('customer.landing', [
            'tenant' => $tenant,
            'landing' => $getLandingPage->draft($tenant, is_string($template) ? $template : null),
            'editing' => $isFrame,
            'note' => $isFrame ? null : 'Pratinjau. Pelanggan melihat halaman ini di domain Anda setelah diterbitkan.',
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Domain sendiri (BQ-154, D-005): save or remove the domain; a new domain is checked right away.
     */
    public function updateDomain(UpdateCustomDomainRequest $request, UpdateCustomDomain $updateCustomDomain): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $domain = $request->validated('custom_domain');
        $updateCustomDomain->execute($tenant, is_string($domain) ? $domain : null);

        return redirect()->route('owner.booking-page', ['section' => 'domain'])->with('sukses', is_string($domain)
            ? 'Domain '.$domain.' disimpan. Arahkan DNS-nya sesuai petunjuk, lalu cek koneksi.'
            : 'Domain sendiri dihapus. Pelanggan memakai link BookQu Anda.');
    }

    /**
     * "Cek sekarang": the DNS check runs at once and reports what the domain points to (AC-HBK-04).
     */
    public function checkDomain(CheckCustomDomain $checkCustomDomain): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $redirect = redirect()->route('owner.booking-page', ['section' => 'domain']);
        if ((string) $tenant->custom_domain === '') {
            return $redirect->with('error', 'Simpan domain terlebih dahulu.');
        }

        $result = $checkCustomDomain->execute($tenant);
        $found = [...$result['cnames'], ...$result['ipv4']];
        $redirect->with('domain_dns', $found);

        if ($result['status'] === CustomDomain::STATUS_CONNECTED) {
            return $redirect->with('sukses', 'Domain terhubung. Pelanggan sudah bisa membuka '.$tenant->custom_domain.'.');
        }

        return $redirect->with('error', match (true) {
            ! $result['configured'] => 'Domain belum bisa dicek karena tujuan DNS BookQu belum diatur. Hubungi tim BookQu.',
            ! $result['pro'] => 'Domain sendiri tersedia di paket Premium. Domain tetap tersimpan dan terhubung lagi setelah paket Premium aktif.',
            ! $result['points'] => 'Domain belum terhubung. DNS saat ini: '.($found !== [] ? implode(', ', $found) : 'tidak ada catatan CNAME atau A').'.',
            default => 'Domain belum terhubung. Catatan TXT kepemilikan belum ditemukan di '.CustomDomain::verificationHost((string) $tenant->custom_domain).'.',
        });
    }

    /**
     * The former landing page builder is now a section of Halaman Booking (owner-portal.md §10.2).
     */
    public function legacyLanding(): RedirectResponse
    {
        return redirect()->route('owner.booking-page', ['section' => 'landing'], 301);
    }

    /**
     * The former appearance and assets pages moved here (BQ-142 plan point 3).
     */
    public function legacyAppearance(): RedirectResponse
    {
        return redirect()->route('owner.booking-page', ['section' => 'tampilan'], 301);
    }

    public function legacyAssets(): RedirectResponse
    {
        return redirect()->route('owner.booking-page', ['section' => 'galeri'], 301);
    }
}
