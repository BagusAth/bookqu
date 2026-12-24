<?php

declare(strict_types=1);

namespace Tests\Feature\Customer;

use App\Actions\Tenant\GetLandingPage;
use App\Domain\Landing\LandingDesign;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\OpeningHour;
use App\Models\OwnerBlockedDate;
use App\Models\Review;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * D-036 (FR-PUBLIC-007): the landing page shows the real data of the business and nothing made up; a section without
 * data is left out.
 */
class LandingPageContentTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00', 'Asia/Jakarta')); // Friday
        $this->tenant = Tenant::factory()->create(['namabisnis' => 'Pangkas <Rapi>', 'jenisbisnis' => 'Barbershop', 'deskripsi' => 'Cukur rambut di Yogyakarta.', 'alamat' => 'Jl. Kaliurang 5', 'nomorhp' => '081234567890']);
    }

    public function test_every_template_and_layout_draws_the_page_with_one_title_and_escaped_text(): void
    {
        $this->fillBusiness();
        foreach (array_keys(LandingDesign::TEMPLATES) as $template) {
            $layouts = max(array_map(fn (array $section): int => count($section['layouts']), LandingDesign::SECTIONS));
            for ($turn = 0; $turn < $layouts; $turn++) {
                $design = LandingDesign::default($template);
                $design['sections'][] = ['type' => 'free', 'content' => ['title' => 'Parkir', 'text' => '<script>x</script>']];
                foreach ($design['sections'] as $index => $section) {
                    $keys = array_keys(LandingDesign::SECTIONS[$section['type']]['layouts']);
                    $design['sections'][$index] = ['visible' => true, 'layout' => $keys[$turn % count($keys)]] + $section;
                }

                $html = $this->draw($design);

                $this->assertSame(1, substr_count($html, '<h1'), "$template, layout $turn");
                $this->assertStringNotContainsString('<script>x', $html);
                $this->assertStringNotContainsString('<Rapi>', $html);
                $this->assertStringContainsString('Rp50.000', $html);
                preg_match_all('/\sid="([^"]+)"/', $html, $ids);
                $this->assertSame(array_unique($ids[1]), $ids[1], "Ids are unique: $template, layout $turn");
            }
        }
    }

    public function test_sections_without_data_are_left_out(): void
    {
        $this->tenant->update(['deskripsi' => null, 'alamat' => '', 'nomorhp' => '']);
        $page = $this->page(LandingDesign::default('bingkai'));

        $this->assertEqualsCanonicalizing(['about', 'services', 'gallery', 'team', 'reviews', 'hours', 'promo', 'location'], $page['empty']);
        $this->assertSame(['hero', 'steps', 'faq', 'closing'], array_column($page['sections'], 'id'));
        $this->assertStringNotContainsString('dari 0 ulasan', $this->draw(LandingDesign::default('bingkai')));
    }

    public function test_reviews_are_the_newest_visible_ones_and_the_average_counts_all(): void
    {
        $this->review('Dinda Maharani', 5, 'Rapi sekali.');
        $this->review('Kevin', 4, 'Cepat.');
        $this->review('Budi Santoso', 1, 'Disembunyikan bisnis.', true);
        $this->review('Tanpa Komentar', 5, null);

        $reviews = collect($this->page(LandingDesign::default('arena'))['sections'])->firstWhere('id', 'reviews');

        $this->assertEqualsCanonicalizing(['Dinda M.', 'Kevin'], array_column($reviews['items'], 'name'));
        $this->assertSame(['3,8', 4], [$reviews['average'], $reviews['count']]);
    }

    public function test_opening_hours_follow_the_week_in_jakarta_and_closed_dates(): void
    {
        foreach ([1, 2, 3, 4, 5] as $day) {
            OpeningHour::create(['idtenant' => $this->tenant->id, 'day_of_week' => $day, 'opens_at' => '09:00', 'closes_at' => '24:00']);
        }

        $hours = $this->page(LandingDesign::default('teduh'))['hours'];
        $this->assertSame([true, 'Buka sekarang, sampai 24.00', '09.00–24.00'], [$hours['today']['now'], $hours['today']['status'], $hours['today']['label']]);
        $this->assertSame([['Senin–Jumat', '09.00–24.00'], ['Sabtu–Minggu', 'Tutup']], array_map(fn (array $group): array => [$group['days'], $group['label']], $hours['groups']));

        OwnerBlockedDate::create(['idtenant' => $this->tenant->id, 'tanggal' => '2026-12-25', 'alasan' => 'Libur']);
        $this->assertSame('Hari ini tutup', $this->page(LandingDesign::default('teduh'))['hours']['today']['status']);
    }

    public function test_the_status_follows_the_clock_also_after_midnight(): void
    {
        OpeningHour::create(['idtenant' => $this->tenant->id, 'day_of_week' => 5, 'opens_at' => '08:00', 'closes_at' => '12:00']);
        OpeningHour::create(['idtenant' => $this->tenant->id, 'day_of_week' => 5, 'opens_at' => '18:00', 'closes_at' => '02:00']);

        foreach ([
            ['2026-12-25 07:59', false, 'Buka hari ini pukul 08.00'],
            ['2026-12-25 11:59', true, 'Buka sekarang, sampai 12.00'],
            ['2026-12-25 12:00', false, 'Buka hari ini pukul 18.00'],
            ['2026-12-25 23:40', true, 'Buka sekarang, sampai 02.00'],
            ['2026-12-26 01:59', true, 'Buka sekarang, sampai 02.00'],
            ['2026-12-26 02:00', false, 'Hari ini tutup'],
        ] as [$at, $now, $status]) {
            $this->travelTo(Carbon::parse($at, 'Asia/Jakarta'));
            $today = $this->page(LandingDesign::default('arena'))['hours']['today'];
            $this->assertSame([$now, $status], [$today['now'], $today['status']], $at);
        }

        OpeningHour::query()->withoutGlobalScopes()->where('opens_at', '18:00')->delete();
        $this->travelTo(Carbon::parse('2026-12-25 12:00', 'Asia/Jakarta'));
        $this->assertSame('Hari ini sudah tutup', $this->page(LandingDesign::default('arena'))['hours']['today']['status']);
    }

    public function test_the_opening_and_the_about_section_do_not_repeat_each_other(): void
    {
        $page = $this->page(LandingDesign::default('arena'));
        $texts = array_column($page['sections'], 'text', 'id');
        $this->assertSame('Cukur rambut di Yogyakarta.', $texts['hero']);
        $this->assertSame('Pangkas <Rapi> melayani Anda di Jl. Kaliurang 5. Lihat jam yang masih kosong, lalu pesan langsung dari HP.', $texts['about']);

        $long = 'Cukur rambut di Yogyakarta. '.str_repeat('Kami sudah lama di sini. ', 10);
        $this->tenant->update(['deskripsi' => $long]);
        $this->assertSame(trim($long), array_column($this->page(LandingDesign::default('arena'))['sections'], 'text', 'id')['about']);
    }

    public function test_a_shared_link_shows_a_photo_or_the_picture_of_the_kind_of_business(): void
    {
        $this->assertStringContainsString('<meta property="og:image" content="'.asset('images/bagikan/salon.jpg').'">', $this->draw(LandingDesign::default('arena')));

        $photo = Asset::create(['idtenant' => $this->tenant->id, 'title' => 'Ruang', 'category' => 'other', 'file_path' => 'assets/ruang.jpg']);
        $this->assertSame(url($photo->url), $this->page(LandingDesign::default('arena'))['shareImage']);
    }

    public function test_a_promo_shows_only_when_chosen_and_valid(): void
    {
        $voucher = Voucher::create(['idtenant' => $this->tenant->id, 'code' => 'HEMAT10', 'discount_type' => 'percentage', 'discount_value' => 10, 'min_spending' => 100000, 'is_active' => true]);
        $design = LandingDesign::default('arena');
        $this->assertStringNotContainsString('HEMAT10', $this->draw($design));

        $design['sections'][array_search('promo', array_column($design['sections'], 'id'), true)]['content']['voucherId'] = $voucher->id;
        $this->assertStringContainsString('HEMAT10', $html = $this->draw($design));
        $this->assertStringContainsString('Diskon 10%', $html);

        $voucher->update(['is_active' => false]);
        $this->assertStringNotContainsString('HEMAT10', $this->draw($design));
    }

    public function test_documents_in_the_gallery_and_records_of_others_never_show(): void
    {
        Asset::create(['idtenant' => $this->tenant->id, 'title' => 'Brosur', 'category' => 'other', 'file_path' => 'assets/brosur.pdf']);
        $other = Tenant::factory()->create();
        $foreign = Asset::create(['idtenant' => $other->id, 'title' => 'Asing', 'category' => 'other', 'file_path' => 'assets/asing.jpg']);
        Service::factory()->create(['idtenant' => $other->id, 'namalayanan' => 'Layanan asing', 'is_active' => true]);
        $design = LandingDesign::default('bingkai');
        $design['sections'][0]['content']['images'] = [$foreign->id];

        $html = $this->draw($design);

        foreach (['brosur.pdf', 'asing.jpg', 'Layanan asing'] as $text) {
            $this->assertStringNotContainsString($text, $html);
        }
    }

    public function test_the_former_landing_page_becomes_a_design(): void
    {
        $migration = require database_path('migrations/2026_12_24_230000_add_designs_to_tenant_landing_pages.php');
        $migration->down();
        DB::table('tenant_landing_pages')->insert([
            'idtenant' => $this->tenant->id, 'template' => 'clinic', 'headline' => 'Rapi tiap hari', 'sections' => json_encode(['layanan']),
            'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $migration->up();

        $row = DB::table('tenant_landing_pages')->where('idtenant', $this->tenant->id)->first();
        $design = LandingDesign::normalize(json_decode($row->published, true));
        $this->assertSame($row->draft, $row->published);
        $this->assertSame(['teduh', 'Rapi tiap hari'], [$design['template'], $design['sections'][0]['content']['title']]);
        $this->assertSame(['hero', 'services', 'closing'], array_column(array_values(array_filter($design['sections'], fn (array $section): bool => $section['visible'])), 'id'));
    }

    /**
     * @param  array<string, mixed>  $design
     * @return array<string, mixed>
     */
    private function page(array $design): array
    {
        return app(GetLandingPage::class)->present($this->tenant, $design);
    }

    /** @param array<string, mixed> $design */
    private function draw(array $design): string
    {
        return view('customer.landing', ['tenant' => $this->tenant, 'landing' => $this->page($design)])->render();
    }

    private function review(string $name, int $rating, ?string $comment, bool $isHidden = false): void
    {
        $booking = Booking::factory()->create(['idtenant' => $this->tenant->id, 'namapelanggan' => $name]);
        Review::create(['idtenant' => $this->tenant->id, 'idbooking' => $booking->id, 'rating' => $rating, 'komentar' => $comment, 'is_hidden' => $isHidden]);
    }

    private function fillBusiness(): void
    {
        Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => 'Potong rambut', 'harga' => 50000, 'is_active' => true]);
        Staff::factory()->create(['idtenant' => $this->tenant->id, 'name' => 'Bayu Aji']);
        Asset::create(['idtenant' => $this->tenant->id, 'title' => 'Ruang cukur', 'category' => 'other', 'file_path' => 'assets/ruang.jpg']);
        OpeningHour::create(['idtenant' => $this->tenant->id, 'day_of_week' => 5, 'opens_at' => '09:00', 'closes_at' => '21:00']);
        $this->review('Dinda Maharani', 5, 'Rapi sekali.');
    }
}
