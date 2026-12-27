<?php

namespace Tests\Feature\Tenancy;

use App\Actions\Tenant\GetStorefrontTenant;
use App\Actions\Tenant\UpdateAppearanceSettings;
use App\Actions\Tenant\UpdateBusinessProfile;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class StorefrontTenantCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-01 08:00:00', 'Asia/Jakarta'));
    }

    public function test_storefront_caches_only_public_fields_for_its_verified_tenant(): void
    {
        $tenant = Tenant::factory()->create(['namabisnis' => 'Studio Rahasia Aman']);
        $other = Tenant::factory()->create(['namabisnis' => 'Bisnis Lain']);

        $this->get('/'.$tenant->slug.'?tenant_id='.$other->id)->assertOk()->assertSee($tenant->namabisnis)->assertDontSee($other->namabisnis);

        $cached = Cache::get('tenant:public:v2:'.$tenant->id);
        $this->assertIsArray($cached);
        $this->assertSame($tenant->id, $cached['id']);
        $this->assertArrayNotHasKey('saldo_platform', $cached);
        $this->assertNull(Cache::get('tenant:slug:'.$tenant->slug));
        $this->get('/'.$other->slug)->assertOk()->assertSee($other->namabisnis);
        $this->assertSame($other->id, Cache::get('tenant:public:v2:'.$other->id)['id']);
    }

    public function test_public_cache_is_invalidated_after_business_and_appearance_updates(): void
    {
        $tenant = Tenant::factory()->create()->refresh();
        app(GetStorefrontTenant::class)->execute($tenant->id);
        app(UpdateAppearanceSettings::class)->execute($tenant, ['theme_color' => '#123456']);
        $this->assertNull(Cache::get('tenant:public:v2:'.$tenant->id));
        $this->assertSame('#123456', app(GetStorefrontTenant::class)->execute($tenant->id)->theme_color);

        app(UpdateBusinessProfile::class)->execute($tenant->user, $tenant, [
            'namabisnis' => 'Updated Studio', 'jenisbisnis' => $tenant->jenisbisnis,
            'alamat' => 'Alamat baru', 'nomorhp' => $tenant->nomorhp,
        ]);
        $this->assertNull(Cache::get('tenant:public:v2:'.$tenant->id));
        $this->assertSame('Updated Studio', app(GetStorefrontTenant::class)->execute($tenant->id)->namabisnis);
    }

    public function test_unregistered_host_cannot_resolve_a_tenant_from_its_slug(): void
    {
        $tenant = Tenant::factory()->create();

        $this->get('http://'.$tenant->slug.'/booking/checkout')->assertNotFound();
        $this->assertNull(Cache::get('tenant:public:v2:'.$tenant->id));
    }
}
