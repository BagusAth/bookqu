<?php

declare(strict_types=1);

namespace Tests\Feature\PublicSite;

use App\Models\EarlyAccessSignup;
use App\Models\PublicPageCount;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Totals per day of BookQu's own public pages and their summary for the platform admin.
 */
class PublicVisitCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_same_day_event_and_source_add_up_in_one_row(): void
    {
        // 18.30 UTC is already the next day in Jakarta.
        $this->travelTo(Carbon::parse('2026-12-27 18:30:00', 'UTC'));

        $this->post('/hitung', ['event' => 'visit_home', 'source' => 'google'])->assertNoContent();
        $this->post('/hitung', ['event' => 'visit_home', 'source' => 'google'])->assertNoContent();
        $this->post('/hitung', ['event' => 'visit_home', 'source' => 'instagram'])->assertNoContent();
        $this->post('/hitung', ['event' => 'demo_booking', 'source' => 'google'])->assertNoContent();

        $this->assertSame([
            ['2026-12-28', 'visit_home', 'google', 2],
            ['2026-12-28', 'visit_home', 'instagram', 1],
            ['2026-12-28', 'demo_booking', 'google', 1],
        ], PublicPageCount::query()->orderBy('id')->get()
            ->map(fn (PublicPageCount $row): array => [$row->day->toDateString(), $row->event->value, $row->source->value, $row->total])->all());
    }

    public function test_only_totals_are_stored(): void
    {
        $this->assertEqualsCanonicalizing(['id', 'day', 'event', 'source', 'total'], Schema::getColumnListing('public_page_counts'));
    }

    public function test_an_unknown_event_is_refused(): void
    {
        foreach ([['event' => 'visit_admin'], ['event' => ['visit_home']], []] as $data) {
            $this->post('/hitung', $data + ['source' => 'google'])->assertStatus(422);
        }

        $this->assertDatabaseCount('public_page_counts', 0);
    }

    public function test_an_unknown_source_counts_as_other(): void
    {
        foreach (['https://contoh.example/?email=a@b.id', ['google'], null] as $source) {
            $this->post('/hitung', ['event' => 'visit_demo', 'source' => $source])->assertNoContent();
        }

        $this->assertDatabaseCount('public_page_counts', 1);
        $this->assertDatabaseHas('public_page_counts', ['event' => 'visit_demo', 'source' => 'lainnya', 'total' => 3]);
    }

    public function test_one_address_cannot_count_without_limit(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->post('/hitung', ['event' => 'visit_home', 'source' => 'langsung'])->assertNoContent();
        }

        $this->post('/hitung', ['event' => 'visit_home', 'source' => 'langsung'])->assertTooManyRequests();
        $this->assertSame(30, PublicPageCount::query()->sole()->total);
    }

    public function test_the_own_domain_of_a_business_does_not_count(): void
    {
        Tenant::factory()->create(['custom_domain' => 'studio-rani.example', 'custom_domain_status' => 'connected']);

        $this->post('http://studio-rani.example/hitung', ['event' => 'visit_home', 'source' => 'google'])->assertNotFound();
        $this->assertDatabaseCount('public_page_counts', 0);
    }

    public function test_admin_sees_the_last_thirty_days_from_visit_to_account(): void
    {
        $this->travelTo(Carbon::parse('2026-12-27 10:00:00', 'Asia/Jakarta'));
        $this->row('2026-12-27', 'visit_home', 'google', 1200);
        $this->row('2026-11-28', 'visit_home', 'langsung', 34);
        $this->row('2026-11-27', 'visit_home', 'whatsapp', 5000);
        $this->row('2026-12-20', 'demo_booking', 'instagram', 310);
        $this->row('2026-12-20', 'visit_early_access', 'google', 95);
        $this->row('2026-12-20', 'visit_demo', 'badge', 41);

        EarlyAccessSignup::factory()->count(3)->create();
        EarlyAccessSignup::factory()->create(['created_at' => '2026-11-27 23:59:00']);

        $admin = $this->admin();
        Tenant::factory()->count(2)->create();
        Tenant::factory()->create(['iduser' => User::factory()->create(['role' => 'owner', 'created_at' => '2026-11-27 12:00:00'])->id]);
        User::factory()->create(['role' => 'owner']); // A team member has no business of their own.

        $response = $this->actingAsAdmin($admin)->get('/admin/early-access')->assertOk()
            ->assertSeeTextInOrder([
                'Pengunjung 30 hari terakhir',
                'Dihitung per tab browser, jadi angkanya perkiraan. Tidak ada data pribadi yang disimpan.',
                'Membuka halaman depan', '1.234',
                'Mencoba demo', '310',
                'Membuka early access', '95',
                'Mendaftar early access', '3',
                'Membuat akun', '2',
                'Membuka halaman demo', '41',
                'Asal kunjungan', 'Google', '1.295', 'Link BookQu di halaman bisnis', '41', 'Langsung', '34',
            ])
            ->assertDontSeeText('Belum ada kunjungan yang tercatat.');

        // The demo booking is not a visit and the WhatsApp row is too old.
        $this->assertSame(['Google', 'Link BookQu di halaman bisnis', 'Langsung'], array_column($response->viewData('visitors')['sources'], 'label'));
        $this->assertSame([1234, 310, 95, 3, 2], array_column($response->viewData('visitors')['steps'], 'total'));
    }

    public function test_admin_sees_an_empty_state_without_visits(): void
    {
        $this->actingAsAdmin($this->admin())->get('/admin/early-access')->assertOk()
            ->assertSeeText('Belum ada kunjungan yang tercatat.')
            ->assertDontSeeText('Asal kunjungan');
    }

    public function test_only_an_admin_sees_the_numbers(): void
    {
        $this->get('/admin/early-access')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'owner']))->get('/admin/early-access')
            ->assertForbidden()->assertDontSeeText('Pengunjung 30 hari terakhir');
    }

    private function row(string $day, string $event, string $source, int $total): void
    {
        PublicPageCount::query()->create(compact('day', 'event', 'source', 'total'));
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    }
}
