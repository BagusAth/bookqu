<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Domain\Landing\LandingDesign;
use App\Infrastructure\Dns\DnsLookup;
use App\Jobs\CheckCustomDomainJob;
use App\Models\Asset;
use App\Models\Plan;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantLandingPage;
use App\Models\TenantMember;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * BQ-154 (owner-portal.md §8.9, FR-PUBLIC-007, D-005): the Landing page and Domain sendiri sections
 * of Halaman Booking, for Pro.
 */
class LandingPageAndDomainTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    /** @var array{cname: array<string, list<string>>, a: array<string, list<string>>, txt: array<string, list<string>>} */
    private array $dns = ['cname' => [], 'a' => [], 'txt' => []];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-12 09:00:00'));
        config([
            'modules.booking-page' => 'released',
            'custom-domains.cname_target' => 'cname.bookqu-edge.net',
            'custom-domains.a_records' => ['203.0.113.10'],
        ]);

        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id, 'slug' => 'studio-rani', 'namabisnis' => 'Studio Rani', 'deskripsi' => 'Studio foto keluarga.']);
        Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => 'Foto Keluarga', 'is_active' => true]);
        $this->subscribe('pro');

        $test = $this;
        $this->app->instance(DnsLookup::class, new class($test) extends DnsLookup
        {
            public function __construct(private readonly LandingPageAndDomainTest $test) {}

            public function cnameTargets(string $host): array
            {
                return $this->test->dnsRecords('cname', $host);
            }

            public function ipv4(string $host): array
            {
                return $this->test->dnsRecords('a', $host);
            }

            public function txt(string $host): array
            {
                return $this->test->dnsRecords('txt', $host);
            }
        });
    }

    /**
     * @return list<string>
     */
    public function dnsRecords(string $type, string $host): array
    {
        return $this->dns[$type][$host] ?? [];
    }

    /** Visit the booking page on a business's domain (D-035), then point named routes back at the platform host, as the owner's browser would. */
    private function visitDomain(string $domain, string $path = '/booking'): TestResponse
    {
        $response = $this->get('http://'.$domain.$path);
        URL::setRequest(Request::create((string) config('app.url')));

        return $response;
    }

    private function connectDomain(string $domain = 'studio.example.com'): void
    {
        $this->tenant->forceFill(['custom_domain' => $domain, 'custom_domain_status' => 'connected'])->save();
    }

    private function subscribe(string $planName): void
    {
        Subscription::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->delete();
        $plan = Plan::updateOrCreate(['namapaket' => $planName], ['hargabulanan' => 100000, 'maxlayanan' => 0, 'maxbooking' => 0, 'isunlimited' => true]);
        Subscription::create([
            'idtenant' => $this->tenant->id, 'idplan' => $plan->id, 'status' => 'active',
            'langganan_mulai' => now()->subMonth(), 'langganan_berakhir' => now()->addMonth(),
        ]);
    }

    private function member(string $role): User
    {
        $user = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $user->id, 'role' => $role, 'accepted_at' => now()]);

        return $user;
    }

    private function asset(?Tenant $tenant = null): Asset
    {
        return Asset::create(['idtenant' => ($tenant ?? $this->tenant)->id, 'title' => 'Banner studio', 'category' => 'banner', 'file_path' => 'assets/banner-'.uniqid().'.jpg']);
    }

    /** @param array<string, mixed>|null $design */
    private function saveLanding(string $action, ?array $design = null, int $revision = 0): TestResponse
    {
        return $this->postJson(route('owner.booking-page.landing'), ['action' => $action, 'design' => $design, 'revision' => $revision]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $contents  section id => content
     * @return array<string, mixed>
     */
    private function design(string $template, array $contents = []): array
    {
        $design = LandingDesign::default($template);
        foreach ($design['sections'] as $index => $section) {
            $design['sections'][$index]['content'] = ($contents[$section['id']] ?? []) + $section['content'];
        }

        return $design;
    }

    private function voucher(Tenant $tenant, string $code, bool $isActive = true): Voucher
    {
        return Voucher::create(['idtenant' => $tenant->id, 'code' => $code, 'discount_type' => 'percentage', 'discount_value' => 10, 'min_spending' => 100000, 'is_active' => $isActive]);
    }

    private function landing(): TenantLandingPage
    {
        return TenantLandingPage::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->firstOrFail();
    }

    private function tenantRow(): Tenant
    {
        return Tenant::withoutGlobalScopes()->findOrFail($this->tenant->id);
    }

    /** The owner publishes the ownership TXT record shown on the Domain sendiri section. */
    private function proveOwnership(string $domain): void
    {
        $this->dns['txt']['_bookqu.'.$domain] = ['bookqu-verify='.$this->tenantRow()->custom_domain_token];
    }

    public function test_ac_hbk_03_landing_page_and_domain_are_refused_below_pro(): void
    {
        $this->subscribe('medium');
        $this->actingAs($this->owner);

        $this->get(route('owner.booking-page', ['section' => 'landing']))->assertOk()->assertSee('Halaman depan tersedia di paket Premium')->assertDontSee('Atur halaman depan');
        $this->get(route('owner.booking-page', ['section' => 'domain']))->assertOk()->assertSee('Domain sendiri tersedia di paket Premium')->assertDontSee('name="custom_domain"', false);

        $this->saveLanding('publish')->assertRedirect(route('owner.subscription'));
        $this->get(route('owner.booking-page.landing.editor'))->assertRedirect(route('owner.subscription'));
        $this->get(route('owner.booking-page.landing.preview'))->assertRedirect(route('owner.subscription'));
        $this->post(route('owner.booking-page.domain'), ['custom_domain' => 'studio.example.com'])->assertRedirect(route('owner.subscription'));
        $this->post(route('owner.booking-page.domain.check'))->assertRedirect(route('owner.subscription'));

        $this->assertSame(0, TenantLandingPage::withoutGlobalScopes()->count());
        $this->assertNull($this->tenantRow()->custom_domain);

        $this->subscribe('pro');
        $this->get(route('owner.booking-page', ['section' => 'landing']))->assertOk()->assertSee('Atur halaman depan');
        $this->get(route('owner.booking-page', ['section' => 'domain']))->assertOk()->assertSee('name="custom_domain"', false)->assertSee('cname.bookqu-edge.net');

        $kasir = $this->member('kasir');
        $this->actingAs($kasir)->get(route('owner.booking-page', ['section' => 'landing']))->assertForbidden();
        $this->actingAs($kasir)->get(route('owner.booking-page.landing.editor'))->assertForbidden();
        $this->saveLanding('save', LandingDesign::default('arena'))->assertForbidden();
        $this->actingAs($kasir)->post(route('owner.booking-page.domain'), ['custom_domain' => 'a.example.com'])->assertForbidden();
    }

    public function test_the_landing_page_is_saved_previewed_and_published_on_the_own_domain(): void
    {
        $this->connectDomain();
        $photo = $this->asset();
        $this->actingAs($this->owner);
        $design = $this->design('teduh', ['hero' => ['title' => '<b>Foto keluarga</b> terbaik', 'images' => [$photo->id]]]);

        $this->saveLanding('save', $design)->assertOk()
            ->assertJson(['revision' => 1, 'published' => false, 'hasChanges' => false, 'message' => null])
            ->assertJsonPath('design.template', 'teduh');
        $this->assertNull($this->landing()->published_at);
        $this->visitDomain('studio.example.com', '/')->assertRedirect('http://studio.example.com/booking');

        $this->get(route('owner.booking-page.landing.preview'))->assertOk()
            ->assertSee('Booking sekarang')->assertSeeText('Didukung oleh BookQu')->assertSee('Pratinjau.')
            ->assertSee('&lt;b&gt;Foto keluarga&lt;/b&gt; terbaik', false)
            ->assertSee('Studio foto keluarga.')
            ->assertSee($photo->url);

        $this->saveLanding('publish', $design, 1)->assertOk()
            ->assertJson(['published' => true, 'message' => 'Halaman depan diterbitkan di studio.example.com.']);
        $this->visitDomain('studio.example.com', '/')->assertOk()
            ->assertSee('&lt;b&gt;Foto keluarga&lt;/b&gt; terbaik', false)
            ->assertDontSee('<b>Foto keluarga</b>', false)
            ->assertSee('data-landing-template="teduh"', false)
            ->assertSee($photo->url)
            ->assertDontSee('Pratinjau.');

        $changed = $this->design('bingkai', ['hero' => ['title' => 'Ditulis tepat sebelum disembunyikan']]);
        $this->saveLanding('unpublish', $changed, 2)->assertOk()->assertJson(['published' => false]);
        $this->visitDomain('studio.example.com', '/')->assertRedirect('http://studio.example.com/booking');
        $this->assertSame('Ditulis tepat sebelum disembunyikan', $this->landing()->draft['sections'][0]['content']['title']);
    }

    public function test_customers_keep_the_published_version_until_the_draft_is_published(): void
    {
        $this->connectDomain();
        $this->actingAs($this->owner);
        $this->saveLanding('publish', $this->design('arena', ['hero' => ['title' => 'Versi pertama']]));

        $this->saveLanding('save', $this->design('bingkai', ['hero' => ['title' => 'Versi kedua']]), 1)->assertJson(['hasChanges' => true]);
        $this->visitDomain('studio.example.com', '/')->assertSee('Versi pertama')->assertDontSee('Versi kedua');

        $this->saveLanding('discard', null, 2)->assertJson(['hasChanges' => false])->assertJsonPath('design.template', 'arena');
        $this->assertSame('Versi pertama', $this->landing()->draft['sections'][0]['content']['title']);

        $this->saveLanding('reset', null, 3)->assertJson(['published' => true, 'hasChanges' => true])->assertJsonPath('design.sections.0.content.title', '');
        $this->visitDomain('studio.example.com', '/')->assertSee('Versi pertama');
    }

    public function test_a_stale_editor_never_overwrites_a_newer_draft(): void
    {
        $this->actingAs($this->owner);
        $this->saveLanding('save', $this->design('arena', ['hero' => ['title' => 'Dari laptop']]));

        $this->saveLanding('save', $this->design('arena', ['hero' => ['title' => 'Dari HP']]), 0)->assertStatus(409)->assertJsonStructure(['message']);
        $this->saveLanding('publish', $this->design('arena'), 0)->assertStatus(409);

        $this->assertSame('Dari laptop', $this->landing()->draft['sections'][0]['content']['title']);
        $this->assertNull($this->landing()->published_at);
    }

    public function test_the_editor_offers_only_records_of_the_business_that_can_be_shown(): void
    {
        $this->tenant->update(['jenisbisnis' => 'Studio Foto']);
        $photo = $this->asset();
        Asset::create(['idtenant' => $this->tenant->id, 'title' => 'Daftar harga', 'category' => 'other', 'file_path' => 'assets/daftar-harga.pdf']);
        $this->asset(Tenant::factory()->create());
        $active = $this->voucher($this->tenant, 'HEMAT10');
        $this->voucher($this->tenant, 'MATI', false);

        $editor = $this->actingAs($this->owner)->get(route('owner.booking-page.landing.editor'))->assertOk()->viewData('editor');

        $this->assertSame([$photo->id], array_column($editor['images'], 'id'));
        $this->assertSame([$active->id], array_column($editor['vouchers'], 'id'));
        $this->assertSame(['Foto Keluarga'], array_column($editor['services'], 'name'));
        $this->assertSame('bingkai', $editor['design']['template'], 'A studio starts with the picture template.');
        $this->assertSame(0, TenantLandingPage::withoutGlobalScopes()->count(), 'Opening the editor stores nothing.');
    }

    public function test_an_image_uploaded_in_the_editor_comes_back_as_data(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner)->post(route('owner.booking-page.media.store'), ['file' => UploadedFile::fake()->image('ruang.jpg', 3000, 1500)], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonStructure(['id', 'url', 'alt']);
        $asset = Asset::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->sole();
        $this->assertSame(['1600x800', 'image/jpeg', Storage::disk('public')->size($asset->file_path)], [$asset->dimensions, $asset->mime_type, (int) $asset->file_size]);
    }

    public function test_the_owner_sees_whether_customers_can_open_the_landing_page(): void
    {
        $this->actingAs($this->owner);
        $page = route('owner.booking-page', ['section' => 'landing']);
        $this->get($page)->assertOk()->assertSee('Halaman depan tampil di domain sendiri')->assertSee('Hubungkan domain');

        $this->saveLanding('publish')->assertJson(['message' => 'Halaman depan diterbitkan. Hubungkan domain sendiri supaya pelanggan bisa melihatnya.']);
        $this->get($page)->assertSee('Belum terlihat pelanggan')->assertSee('Hubungkan domain')->assertDontSee('Tampil di studio.example.com');

        $this->tenant->forceFill(['custom_domain' => 'studio.example.com', 'custom_domain_status' => 'pending'])->save();
        $this->get($page)->assertSee('Halaman depan tampil setelah studio.example.com terhubung.')->assertSee('Lihat status domain');

        $this->connectDomain();
        $this->get($page)->assertSee('Tampil di studio.example.com')->assertSee('href="https://studio.example.com"', false);

        $this->saveLanding('unpublish', null, 1);
        $this->get($page)->assertSee('studio.example.com sekarang membuka halaman booking.');
    }

    public function test_the_gallery_reads_the_use_of_its_images_once(): void
    {
        $queries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->owner)->get(route('owner.booking-page', ['section' => 'galeri']))->assertOk();

            return count(DB::getQueryLog());
        };
        $this->asset();
        $queries();
        $one = $queries();
        for ($i = 0; $i < 5; $i++) {
            $this->asset();
        }

        $this->assertSame($one, $queries());
    }

    public function test_records_of_other_businesses_never_enter_the_design_and_unknown_choices_are_refused(): void
    {
        $other = Tenant::factory()->create();
        $foreign = $this->asset($other);
        $service = Service::factory()->create(['idtenant' => $other->id]);
        $voucher = $this->voucher($other, 'LUAR');
        $this->actingAs($this->owner);

        $this->saveLanding('save', $this->design('arena', [
            'hero' => ['images' => [$foreign->id]], 'services' => ['serviceIds' => [$service->id]], 'promo' => ['voucherId' => $voucher->id],
        ]))->assertOk()->assertDontSee($foreign->file_path);
        $this->assertSame(['images' => [], 'services' => [], 'vouchers' => []], LandingDesign::references($this->landing()->draft));

        $this->saveLanding('save', ['template' => 'neon'], 1)->assertJsonValidationErrors('design.template');
        $this->saveLanding('save', ['template' => 'arena', 'sections' => [['type' => 'script']]], 1)->assertJsonValidationErrors('design.sections.0.type');
        $this->saveLanding('save', null, 1)->assertJsonValidationErrors('design');
        $this->saveLanding('hapus', null, 1)->assertJsonValidationErrors('action');
        $this->assertSame(1, $this->landing()->revision);
    }

    public function test_another_template_can_be_tried_without_saving_it(): void
    {
        $this->actingAs($this->owner);
        $this->saveLanding('save', $this->design('arena', ['hero' => ['title' => 'Judul saya']]));

        $this->get(route('owner.booking-page.landing.preview', ['template' => 'etalase', 'frame' => 1]))->assertOk()
            ->assertSee('data-landing-template="etalase"', false)->assertSee('Judul saya')->assertDontSee('Pratinjau.');
        $this->assertSame('arena', $this->landing()->draft['template']);
    }

    public function test_a_published_landing_page_disappears_when_the_plan_drops_below_pro_and_its_images_follow_the_gallery(): void
    {
        $this->connectDomain();
        $photo = $this->asset();
        $this->actingAs($this->owner);
        $this->saveLanding('publish', $this->design('teduh', ['hero' => ['title' => 'Klinik ramah keluarga'], 'about' => ['images' => [$photo->id]]]));
        $this->visitDomain('studio.example.com', '/')->assertSee('Klinik ramah keluarga');

        $this->delete(route('owner.booking-page.media.destroy', $photo->id))->assertSessionHasErrors('asset');
        $this->delete(route('owner.booking-page.media.destroy', $photo->id), ['confirm' => 1])->assertSessionHasNoErrors();
        $landing = $this->landing();
        $this->assertSame([], LandingDesign::references($landing->draft)['images']);
        $this->assertSame([], LandingDesign::references($landing->published)['images']);
        $this->assertSame(2, $landing->revision, 'An open editor has to load the page again.');

        $this->subscribe('medium');
        $this->visitDomain('studio.example.com', '/')->assertRedirect('http://studio.example.com/booking');
    }

    public function test_ac_hbk_04_a_domain_is_accepted_only_once_and_stored_normalised(): void
    {
        Tenant::factory()->create(['custom_domain' => 'booking.example.com']);
        Queue::fake();
        $this->actingAs($this->owner);

        $this->post(route('owner.booking-page.domain'), ['custom_domain' => 'Booking.Example.com'])->assertSessionHasErrors('custom_domain');
        foreach (['localhost', '127.0.0.1', 'tanpa-titik', 'bookqu.test', 'studio.bookqu.test', 'a b.example.com', 'http://'] as $invalid) {
            $this->post(route('owner.booking-page.domain'), ['custom_domain' => $invalid])->assertSessionHasErrors('custom_domain');
        }
        $this->assertNull($this->tenantRow()->custom_domain);

        $this->post(route('owner.booking-page.domain'), ['custom_domain' => ' https://Studio.Example.com./harga '])->assertSessionHasNoErrors();

        $tenant = $this->tenantRow();
        $this->assertSame('studio.example.com', $tenant->custom_domain);
        $this->assertSame('pending', $tenant->custom_domain_status);
        $this->assertNull($tenant->custom_domain_verified_at);
        Queue::assertPushed(CheckCustomDomainJob::class, fn (CheckCustomDomainJob $job): bool => $job->tenantId === (int) $this->tenant->id);

        $this->post(route('owner.booking-page.domain'), ['custom_domain' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->tenantRow()->custom_domain);
        $this->assertNull($this->tenantRow()->custom_domain_status);
    }

    public function test_ac_hbk_04_the_check_reports_the_real_dns_state_and_only_a_connected_domain_resolves(): void
    {
        Queue::fake();
        $this->actingAs($this->owner);
        $this->post(route('owner.booking-page.domain'), ['custom_domain' => 'studio.example.com']);

        $this->visitDomain('studio.example.com')->assertNotFound();

        $this->dns['cname']['studio.example.com'] = ['other-host.example.net'];
        $this->post(route('owner.booking-page.domain.check'))->assertSessionHas('error');
        $this->assertSame('not_connected', $this->tenantRow()->custom_domain_status);
        $this->get(route('owner.booking-page', ['section' => 'domain']))->assertSee('Belum terhubung')->assertSee('other-host.example.net');
        $this->visitDomain('studio.example.com')->assertNotFound();

        $this->dns['cname']['studio.example.com'] = ['CNAME.bookqu-edge.net.'];
        $this->proveOwnership('studio.example.com');
        $this->post(route('owner.booking-page.domain.check'))->assertSessionHas('sukses');
        $tenant = $this->tenantRow();
        $this->assertSame('connected', $tenant->custom_domain_status);
        $this->assertNotNull($tenant->custom_domain_verified_at);
        $this->assertNotNull($tenant->custom_domain_checked_at);
        $this->get(route('owner.booking-page', ['section' => 'domain']))->assertSee('Terhubung');
        $this->visitDomain('studio.example.com')->assertOk()->assertSee('Studio Rani');

        // The hourly check notices a domain that moved away and stops serving it.
        $this->dns['cname']['studio.example.com'] = [];
        $this->artisan('domains:check')->assertSuccessful();
        $this->assertSame('not_connected', $this->tenantRow()->custom_domain_status);
        $this->visitDomain('studio.example.com')->assertNotFound();
    }

    /** §8.9: steps before a domain is saved, the records while it waits, neither once it is connected. */
    public function test_the_domain_section_shows_only_what_the_current_state_needs(): void
    {
        Queue::fake();
        $page = route('owner.booking-page', ['section' => 'domain']);

        $this->actingAs($this->owner)->get($page)->assertSee('Tiga langkah menghubungkan domain')->assertSee('Dengan domain sendiri')->assertDontSee('Tambahkan dua catatan ini')->assertDontSee('id="remove-domain"', false);

        $this->post(route('owner.booking-page.domain'), ['custom_domain' => 'studio.example.com']);
        $this->get($page)->assertSee('Menunggu pengecekan')->assertSee('Tambahkan dua catatan ini')->assertSee('id="remove-domain"', false)->assertDontSee('Tiga langkah menghubungkan domain');

        $this->connectDomain();
        $this->get($page)->assertSee('Domain Anda, sudah terhubung')->assertSee('https://studio.example.com')->assertDontSee('Tambahkan dua catatan ini');
    }

    public function test_the_domain_is_not_offered_for_checking_while_bookqu_has_no_dns_target(): void
    {
        Queue::fake();
        $this->actingAs($this->owner)->post(route('owner.booking-page.domain'), ['custom_domain' => 'studio.example.com']);
        config(['custom-domains.cname_target' => '', 'custom-domains.a_records' => []]);

        $this->get(route('owner.booking-page', ['section' => 'domain']))->assertOk()
            ->assertSee('Domain belum bisa dihubungkan')->assertSee(route('owner.help'))->assertDontSee('Cek sekarang');
    }

    public function test_an_apex_domain_connects_through_the_configured_a_record(): void
    {
        Queue::fake();
        $this->actingAs($this->owner);
        $this->post(route('owner.booking-page.domain'), ['custom_domain' => 'studiorani.id']);

        $this->dns['a']['studiorani.id'] = ['198.51.100.7'];
        $this->post(route('owner.booking-page.domain.check'));
        $this->assertSame('not_connected', $this->tenantRow()->custom_domain_status);

        $this->dns['a']['studiorani.id'] = ['198.51.100.7', '203.0.113.10'];
        $this->proveOwnership('studiorani.id');
        $this->post(route('owner.booking-page.domain.check'));
        $this->assertSame('connected', $this->tenantRow()->custom_domain_status);
        $this->visitDomain('studiorani.id')->assertOk()->assertSee('Studio Rani');
    }

    public function test_without_configured_targets_no_domain_is_marked_connected(): void
    {
        config(['custom-domains.cname_target' => '', 'custom-domains.a_records' => []]);
        Queue::fake();
        $this->actingAs($this->owner);
        $this->post(route('owner.booking-page.domain'), ['custom_domain' => 'studio.example.com']);
        $this->dns['cname']['studio.example.com'] = ['cname.bookqu-edge.net'];

        $this->post(route('owner.booking-page.domain.check'))->assertSessionHas('error');
        $this->assertSame('not_connected', $this->tenantRow()->custom_domain_status);
    }

    public function test_a_domain_pointing_here_does_not_connect_without_this_businesss_ownership_record(): void
    {
        Queue::fake();
        $this->actingAs($this->owner);
        $this->post(route('owner.booking-page.domain'), ['custom_domain' => 'studio.example.com']);
        $this->dns['cname']['studio.example.com'] = ['cname.bookqu-edge.net'];
        $token = (string) $this->tenantRow()->custom_domain_token;
        $this->assertSame(32, strlen($token));
        $this->get(route('owner.booking-page', ['section' => 'domain']))
            ->assertSee('_bookqu.studio.example.com')->assertSee('bookqu-verify='.$token);

        // Pointing the domain here is not proof of ownership.
        $this->post(route('owner.booking-page.domain.check'))->assertSessionHas('error');
        $this->assertSame('not_connected', $this->tenantRow()->custom_domain_status);

        // Another business's token does not prove it either.
        $this->dns['txt']['_bookqu.studio.example.com'] = ['bookqu-verify='.str_repeat('a', 32)];
        $this->post(route('owner.booking-page.domain.check'));
        $this->assertSame('not_connected', $this->tenantRow()->custom_domain_status);
        $this->visitDomain('studio.example.com')->assertNotFound();

        $this->proveOwnership('studio.example.com');
        $this->post(route('owner.booking-page.domain.check'))->assertSessionHas('sukses');
        $this->visitDomain('studio.example.com')->assertOk();

        // A new domain needs a new record.
        $this->post(route('owner.booking-page.domain'), ['custom_domain' => 'booking.example.com']);
        $this->assertNotSame($token, $this->tenantRow()->custom_domain_token);
    }

    public function test_the_hourly_check_stops_a_connected_domain_once_the_business_drops_below_pro(): void
    {
        Queue::fake();
        $this->actingAs($this->owner);
        $this->post(route('owner.booking-page.domain'), ['custom_domain' => 'studio.example.com']);
        $this->dns['cname']['studio.example.com'] = ['cname.bookqu-edge.net'];
        $this->proveOwnership('studio.example.com');
        $this->post(route('owner.booking-page.domain.check'));
        $this->assertSame('connected', $this->tenantRow()->custom_domain_status);

        $this->subscribe('small');
        $this->artisan('domains:check')->assertSuccessful();

        $this->assertSame('not_connected', $this->tenantRow()->custom_domain_status);
        $this->assertSame('studio.example.com', $this->tenantRow()->custom_domain);
        $this->visitDomain('studio.example.com')->assertNotFound();
    }

    public function test_the_former_landing_page_path_redirects_to_its_section(): void
    {
        $this->actingAs($this->owner)->get('/owner/landing-page')
            ->assertStatus(301)
            ->assertRedirect(route('owner.booking-page', ['section' => 'landing']));
    }
}
