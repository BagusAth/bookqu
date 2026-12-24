<?php

declare(strict_types=1);

namespace App\Actions\Tenant;

use App\Actions\Booking\AcceptsOnlineBookings;
use App\Actions\Customer\GetCustomerPanel;
use App\Actions\Schedule\GetStartingPrices;
use App\Domain\Booking\StaffRoster;
use App\Domain\Landing\LandingDesign;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\PlanCapability;
use App\Models\Asset;
use App\Models\Review;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantLandingPage;
use App\Models\Voucher;
use App\Support\CustomerBookingRoutes;
use App\Support\LandingArtwork;
use App\Support\LandingCopy;
use App\Support\LandingPalette;
use App\Support\Rupiah;
use App\Support\ShareImage;
use App\Support\StorefrontBranding;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * The landing page of a business (D-035, D-036, FR-PUBLIC-007), ready to draw: the chosen design filled with the
 * business's own data. Prices, hours, reviews, staff and promos are read here and never stored in the design. A section
 * without data is left out and reported in `empty`, so the editor can say why.
 *
 * @phpstan-type Picture array{url: ?string, art: ?string, alt: string}
 */
class GetLandingPage
{
    /** Default tone of each section per template; `auto` in the design means this one. */
    private const array TONES = [
        'arena' => ['hero' => 'brand', 'about' => 'soft', 'steps' => 'brand', 'hours' => 'soft', 'location' => 'soft', 'closing' => 'brand', 'team' => 'soft'],
        'etalase' => ['hero' => 'soft', 'services' => 'soft-strong', 'about' => 'soft', 'reviews' => 'companion', 'location' => 'companion', 'closing' => 'soft-strong'],
        'teduh' => ['hero' => 'soft', 'steps' => 'soft', 'reviews' => 'soft', 'closing' => 'soft', 'team' => 'soft'],
        'bingkai' => ['services' => 'soft', 'team' => 'soft', 'faq' => 'soft', 'closing' => 'soft-strong', 'promo' => 'soft'],
    ];

    /** Sections the menu at the top links to, in the visitor's words. */
    private const array MENU = ['services' => 'Layanan', 'about' => 'Tentang', 'hours' => 'Jam buka', 'location' => 'Lokasi'];

    private const int REVIEWS = 3;

    private const int SERVICES = 4;

    public function __construct(private GetLandingHours $getLandingHours, private AcceptsOnlineBookings $acceptsOnlineBookings, private TenantContext $tenantContext) {}

    /**
     * The published landing page for the home of the business's own domain, or null.
     *
     * @return array<string, mixed>|null
     */
    public function published(Tenant $tenant): ?array
    {
        $landing = $this->publishedRow($tenant);

        return $landing === null ? null : $this->present($tenant, $landing->published ?? []);
    }

    /** Whether the home of the own domain shows a landing page now; also for a caller outside a tenant. */
    public function isShown(Tenant $tenant): bool
    {
        return $this->tenantContext->run((int) $tenant->id, fn (): bool => $this->publishedRow($tenant) !== null);
    }

    /**
     * The draft as the owner sees it, or another template tried on it.
     *
     * @return array<string, mixed>
     */
    public function draft(Tenant $tenant, ?string $template = null): array
    {
        $draft = TenantLandingPage::query()->where('idtenant', $tenant->id)->first()->draft ?? SaveLandingPage::firstDesign($tenant);

        return $this->present($tenant, $template === null ? $draft : LandingDesign::withTemplate(LandingDesign::normalize($draft), $template));
    }

    /**
     * @param  array<string, mixed>  $design
     * @return array<string, mixed>
     */
    public function present(Tenant $tenant, array $design): array
    {
        return $this->tenantContext->run((int) $tenant->id, fn (): array => $this->fill($tenant, LandingDesign::normalize($design)));
    }

    private function publishedRow(Tenant $tenant): ?TenantLandingPage
    {
        $landing = TenantLandingPage::query()->where('idtenant', $tenant->id)->whereNotNull('published_at')->whereNotNull('published')->first();
        if ($landing === null) {
            return null;
        }

        $subscription = Subscription::with('plan')->where('idtenant', $tenant->id)->latest('id')->first();

        return EntitlementRules::canAccessFeature($subscription, PlanCapability::FEATURE_LANDING_PAGE)['allowed'] ? $landing : null;
    }

    /**
     * @param  array<string, mixed>  $design  normalized
     * @return array<string, mixed>
     */
    private function fill(Tenant $tenant, array $design): array
    {
        $template = $design['template'];
        $copy = LandingCopy::for($tenant);
        $hours = $this->getLandingHours->execute($tenant);
        $assets = Asset::query()->where('idtenant', $tenant->id)->latest()->latest('id')->get()
            ->filter(fn (Asset $asset): bool => $asset->isImage())->keyBy('id');
        $services = Service::query()->where('idtenant', $tenant->id)->where('is_active', true)
            ->orderByDesc('is_popular')->orderBy('namalayanan')->orderBy('id')->get();
        $startingPrices = app(GetStartingPrices::class)->execute($tenant, $services);
        $cards = $services->map(fn (Service $service): array => $this->service($tenant, $service, $startingPrices[(int) $service->id]));
        $photos = $this->photos($tenant, $assets);
        // The opening and the closing never stay without a picture: the owner's photos first, then those of the services.
        $pictures = $this->fillUp([...$this->banner($tenant), ...$photos], $cards->pluck('picture')->all(), $tenant);

        $sections = $empty = [];
        foreach ($design['sections'] as $section) {
            $texts = $copy[$section['type']] ?? [];
            $content = $section['content'];
            foreach (array_keys(LandingDesign::TEXTS[$section['type']] ?? []) as $key) {
                $content[$key] = $content[$key] !== '' ? $content[$key] : (string) ($texts[$key] ?? '');
            }
            $chosen = $this->chosen($assets, $content['images'] ?? []);

            $data = match ($section['type']) {
                'hero' => ['pictures' => $this->fillUp($chosen, $pictures, $tenant)],
                'services' => $this->services($cards, $content['serviceIds'], $section['layout'], $template),
                'about' => $content['text'] === '' ? null : ['picture' => $chosen[0] ?? $pictures[1]],
                'steps' => ['items' => $this->steps($content['items'], $texts['items']), 'pictures' => $pictures],
                'gallery' => ($gallery = $chosen !== [] ? $chosen : array_slice($photos, 0, LandingDesign::IMAGES['gallery'])) === [] ? null : ['pictures' => $gallery],
                'hours' => $hours['week'] === [] ? null : [],
                'reviews' => $this->reviews($tenant),
                'team' => $this->team($tenant),
                'promo' => $this->promo($tenant, $content['voucherId']),
                'faq' => $this->questions($content['items'] ?? $texts['items']),
                'location' => trim($tenant->alamat.$tenant->nomorhp) === '' ? null : ['picture' => $chosen[0] ?? null],
                'closing' => ['pictures' => array_reverse($pictures)],
                'free' => $content['title'] === '' && $content['text'] === '' ? null : ['picture' => $chosen[0] ?? null],
                default => null,
            };
            if ($data === null) {
                $empty[] = $section['id'];
            } elseif ($section['visible']) {
                $sections[] = [
                    'id' => $section['id'], 'type' => $section['type'], 'layout' => $section['layout'],
                    'tone' => $section['tone'] === 'auto' ? (self::TONES[$template][$section['type']] ?? 'plain') : $section['tone'],
                ] + $data + $content;
            }
        }

        $opening = $sections[0];
        $colors = LandingPalette::resolve($design['theme']['colors'], StorefrontBranding::for($tenant)['color']);
        $font = LandingDesign::FONTS[$design['theme']['font']];

        return [
            'template' => $template,
            'kind' => LandingArtwork::kind($tenant->jenisbisnis, $tenant->namabisnis),
            'classes' => "t-{$template} r-{$design['theme']['corners']} b-{$design['theme']['button']} h-{$design['theme']['font']}".($design['theme']['motion'] ? '' : ' still'),
            'colors' => $colors,
            'style' => $this->style(LandingPalette::variables($colors), $font),
            'fontsUrl' => self::fontsUrl([$font]),
            'sections' => $sections,
            'empty' => $empty,
            'menu' => array_intersect_key(self::MENU, array_flip(array_column($sections, 'type'))),
            'button' => $opening['button'],
            'title' => $opening['title'],
            'description' => $opening['text'],
            'shareImage' => ShareImage::for($tenant, $opening['pictures'][0]['url'] ?? null),
            'canPick' => $this->acceptsOnlineBookings->execute($tenant),
            'pickUrl' => CustomerBookingRoutes::url('customer.booking.select-program', $tenant->slug),
            'hours' => $hours,
            'servicesCount' => $services->count(),
            'startingPrice' => $services->isEmpty() ? null : Rupiah::format(min(array_column($startingPrices, 'price'))),
            'address' => trim((string) $tenant->alamat),
            'phone' => trim((string) $tenant->nomorhp),
            'whatsappUrl' => GetCustomerPanel::whatsAppUrl((string) $tenant->nomorhp),
            'mapsUrl' => $this->mapsUrl($tenant),
        ];
    }

    /**
     * The Google Fonts address of these font pairs.
     *
     * @param  iterable<array{heading: string, body: string}>  $pairs
     */
    public static function fontsUrl(iterable $pairs): string
    {
        $families = [];
        foreach ($pairs as $pair) {
            // These two headings come in fewer weights; asking for more would fail the whole request.
            $families[$pair['heading']] = match ($pair['heading']) {
                'Lilita One' => '',
                'Philosopher' => ':wght@400;700',
                'Barlow Condensed' => ':ital,wght@0,500;0,700;1,700',
                default => ':wght@400;500;600;700',
            };
            $families[$pair['body']] ??= ':wght@400;500;600;700';
        }

        return 'https://fonts.googleapis.com/css2?'.implode('&', array_map(
            fn (string $family, string $weights): string => 'family='.str_replace(' ', '+', $family).$weights,
            array_keys($families), $families,
        )).'&display=swap';
    }

    /**
     * @param  array<string, string>  $variables
     * @param  array{heading: string, body: string, ...}  $font
     */
    private function style(array $variables, array $font): string
    {
        $variables['--heading'] = "'{$font['heading']}'";
        $variables['--body'] = "'{$font['body']}'";

        return implode(';', array_map(fn (string $name, string $value): string => $name.':'.$value, array_keys($variables), $variables));
    }

    /**
     * @param  array{price: int, varies: bool}  $starting
     * @return array{name: string, price: string, priceVaries: bool, unit: string, duration: string, text: string, picture: Picture, id: int}
     */
    private function service(Tenant $tenant, Service $service, array $starting): array
    {
        $name = (string) $service->namalayanan;
        $photo = $service->cover_image_url;

        return [
            'id' => (int) $service->id,
            'name' => $name,
            'price' => Rupiah::format($starting['price']),
            'priceVaries' => $starting['varies'],
            'unit' => (string) ($service->satuan_harga ?: 'sesi'),
            'duration' => ($service->durasi ?: 60).' '.($service->satuan_durasi ?: 'menit'),
            'text' => mb_strimwidth(trim((string) $service->deskripsi), 0, 110, '…'),
            'picture' => ['url' => $photo, 'art' => $photo === null ? LandingArtwork::forService($name, $tenant->jenisbisnis) : null, 'alt' => ''],
        ];
    }

    /**
     * @param  Collection<int, covariant array<string, mixed>>  $cards
     * @param  list<int>  $chosen
     * @return array{items: list<array<string, mixed>>}|null
     */
    private function services(Collection $cards, array $chosen, string $layout, string $template): ?array
    {
        $picked = $cards->keyBy('id')->only($chosen)->sortBy(fn (array $card): int => (int) array_search($card['id'], $chosen, true));
        $items = $picked->isNotEmpty() ? $picked : $cards->take($layout === 'cards' || ($layout === 'signature' && $template === 'teduh') ? 3 : self::SERVICES);

        return $items->isEmpty() ? null : ['items' => $items->values()->all()];
    }

    /**
     * @param  list<array{title: string, text: string}>|null  $own
     * @param  list<array{title: string, text: string}>  $ready
     * @return list<array{title: string, text: string}>
     */
    private function steps(?array $own, array $ready): array
    {
        return array_map(fn (array $step, int $index): array => [
            'title' => ($own[$index]['title'] ?? '') !== '' ? $own[$index]['title'] : $step['title'],
            'text' => ($own[$index]['text'] ?? '') !== '' ? $own[$index]['text'] : $step['text'],
        ], $ready, array_keys($ready));
    }

    /**
     * @param  list<array{title: string, text: string}>  $items
     * @return array{items: list<array{title: string, text: string}>}|null
     */
    private function questions(array $items): ?array
    {
        $items = array_values(array_filter($items, fn (array $item): bool => $item['title'] !== '' && $item['text'] !== ''));

        return $items === [] ? null : ['items' => $items];
    }

    /**
     * The newest comments that are not hidden. The average counts every review, also the hidden ones, so hiding a low
     * rating never makes the business look better than its customers say.
     *
     * @return array{items: list<array{rating: int, comment: string, name: string}>, average: string, count: int}|null
     */
    private function reviews(Tenant $tenant): ?array
    {
        $items = Review::query()->where('idtenant', $tenant->id)->where('is_hidden', false)
            ->whereNotNull('komentar')->where('komentar', '!=', '')
            ->with('booking:id,idtenant,namapelanggan')->latest()->latest('id')->limit(self::REVIEWS)->get();
        if ($items->isEmpty()) {
            return null;
        }

        return [
            'items' => $items->map(fn (Review $review): array => [
                'rating' => max(1, min(5, (int) $review->rating)),
                'comment' => mb_strimwidth(trim((string) $review->komentar), 0, 220, '…'),
                'name' => self::shortName((string) $review->booking?->namapelanggan),
            ])->values()->all(),
            'average' => number_format((float) Review::query()->where('idtenant', $tenant->id)->avg('rating'), 1, ',', '.'),
            'count' => Review::query()->where('idtenant', $tenant->id)->count(),
        ];
    }

    /** "Dinda Maharani" becomes "Dinda M.": a customer agreed to a review, not to a full name on a public page. */
    private static function shortName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return match (count($parts)) {
            0 => 'Pelanggan',
            1 => $parts[0],
            default => $parts[0].' '.mb_strtoupper(mb_substr((string) end($parts), 0, 1)).'.',
        };
    }

    /** @return array{items: list<array{name: string, initials: string, photo: ?string}>}|null */
    private function team(Tenant $tenant): ?array
    {
        $items = array_map(fn ($staff): array => [
            'name' => (string) $staff->name,
            'initials' => mb_strtoupper(implode('', array_map(fn (string $part): string => mb_substr($part, 0, 1), array_slice(preg_split('/\s+/u', trim((string) $staff->name)) ?: [], 0, 2)))),
            'photo' => $staff->image_path ? Storage::url($staff->image_path) : null,
        ], StaffRoster::bookable((int) $tenant->id));

        return $items === [] ? null : ['items' => $items];
    }

    /**
     * Only the promo the owner picked for this page, and only while customers can use it: a code is private until then.
     *
     * @return array{code: string, offer: string, terms: string}|null
     */
    private function promo(Tenant $tenant, ?int $voucherId): ?array
    {
        $voucher = $voucherId === null ? null : Voucher::query()->where('idtenant', $tenant->id)->find($voucherId);
        // The minimum order is a condition for the customer, not a reason to hide the promo.
        if ($voucher === null || ! $voucher->isValid((float) $voucher->min_spending)) {
            return null;
        }

        return self::describe($voucher);
    }

    /** @return array{code: string, offer: string, terms: string} */
    public static function describe(Voucher $voucher): array
    {
        $isPercentage = $voucher->discount_type === 'percentage';
        $terms = array_filter([
            $voucher->min_spending > 0 ? 'Belanja minimal '.Rupiah::format($voucher->min_spending).'.' : null,
            $isPercentage && $voucher->max_discount > 0 ? 'Potongan sampai '.Rupiah::format($voucher->max_discount).'.' : null,
            ! empty($voucher->applicable_services) && $voucher->applicable_services !== 'all' ? 'Untuk layanan tertentu.' : null,
            $voucher->quietHoursLabel() !== null ? 'Berlaku '.$voucher->quietHoursLabel().'.' : null,
            $voucher->end_date !== null ? 'Sampai '.Carbon::parse($voucher->end_date)->locale('id')->translatedFormat('j M Y').'.' : null,
        ]);

        return [
            'code' => (string) $voucher->code,
            'offer' => 'Diskon '.($isPercentage ? rtrim(rtrim(number_format((float) $voucher->discount_value, 2, ',', ''), '0'), ',').'%' : Rupiah::format($voucher->discount_value)),
            'terms' => implode(' ', $terms),
        ];
    }

    /**
     * @param  Collection<int|string, Asset>  $assets
     * @param  list<int>  $ids
     * @return list<Picture>
     */
    private function chosen(Collection $assets, array $ids): array
    {
        return array_values(array_map($this->picture(...), array_filter(array_map(fn (int $id): ?Asset => $assets->get($id), $ids))));
    }

    /**
     * Photos for a page whose owner chose none: the gallery without the logo.
     *
     * @param  Collection<int|string, Asset>  $assets
     * @return list<Picture>
     */
    private function photos(Tenant $tenant, Collection $assets): array
    {
        return $assets->reject(fn (Asset $asset): bool => $asset->category === 'logo' || $asset->file_path === $tenant->logo_path || $asset->file_path === $tenant->banner_path)
            ->map($this->picture(...))->values()->all();
    }

    /** @return list<Picture> */
    private function banner(Tenant $tenant): array
    {
        return $tenant->banner_path ? [['url' => Storage::url($tenant->banner_path), 'art' => null, 'alt' => '']] : [];
    }

    /** @return Picture */
    private function picture(Asset $asset): array
    {
        return ['url' => $asset->url, 'art' => null, 'alt' => (string) $asset->title];
    }

    /**
     * Five pictures: these first, then the others, then drawings that fit the business.
     *
     * @param  list<Picture>  $first
     * @param  array<int, Picture>  $others
     * @return non-empty-list<Picture>
     */
    private function fillUp(array $first, array $others, Tenant $tenant): array
    {
        $drawings = array_map(fn (string $variant): array => ['url' => null, 'art' => LandingArtwork::forBusiness($tenant->jenisbisnis, $tenant->namabisnis).$variant, 'alt' => ''], ['', '2', '3', '', '2']);

        return array_slice(collect([...$first, ...$others, ...$drawings])->unique(fn (array $picture): string => $picture['url'] ?? (string) $picture['art'])->concat($drawings)->values()->all(), 0, 5);
    }

    /** The place the owner saved, or a search for the address. */
    private function mapsUrl(Tenant $tenant): ?string
    {
        // The cached storefront tenant leaves this column out.
        $saved = trim((string) ($tenant->map_url ?? Tenant::query()->whereKey($tenant->id)->value('map_url')));
        if (preg_match('#^https?://#i', $saved) === 1) {
            return $saved;
        }

        $address = trim((string) $tenant->alamat);

        return $address === '' ? null : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($tenant->namabisnis.', '.$address);
    }
}
