<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Actions\Tenant\GetStorefrontTenant;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use App\Support\CustomerBookingRoutes;
use App\Support\HeaderPattern;
use App\Support\StorefrontBranding;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * BQ-142 (owner-portal.md §8.9): Halaman Booking with Link & QR, Materi promosi, Tampilan and
 * Galeri media. The page is behind the hidden `booking-page` module until the Tech Lead releases it
 * (ADR-0021), so these tests release it explicitly.
 */
class BookingPageSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-20 10:00:00', 'Asia/Jakarta'));
        config(['modules.booking-page' => 'released']);
        Storage::fake('public');

        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id, 'slug' => 'studio-cahaya', 'namabisnis' => 'Studio Cahaya']);
        app(CreateTrialSubscription::class)->execute($this->tenant);
        Service::factory()->create(['idtenant' => $this->tenant->id, 'is_active' => true]);
    }

    private function asset(?Tenant $tenant = null, string $category = 'logo'): Asset
    {
        $tenant ??= $this->tenant;
        $path = "tenants/{$tenant->id}/assets/".$category.'-'.uniqid().'.png';
        Storage::disk('public')->put($path, 'img');

        return Asset::withoutGlobalScopes()->create([
            'idtenant' => $tenant->id, 'title' => ucfirst($category), 'category' => $category, 'file_path' => $path, 'mime_type' => 'image/png', 'file_size' => 3,
        ]);
    }

    private function link(): string
    {
        return CustomerBookingRoutes::url('customer.booking.program', $this->tenant->fresh()->slug);
    }

    private function member(string $role): User
    {
        $user = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $user->id, 'role' => $role, 'accepted_at' => now()]);

        return $user;
    }

    public function test_page_has_sharing_materials_appearance_and_gallery(): void
    {
        $this->actingAs($this->owner)->get(route('owner.booking-page'))
            ->assertOk()
            ->assertSee('Bagikan')
            ->assertSee('Teks siap pakai')
            ->assertSee('Tampilan')
            ->assertSee('Galeri')
            ->assertSee($this->link())
            ->assertSee('https://wa.me/?text=', false);

        $this->get(route('owner.booking-page', ['section' => 'promosi']))
            ->assertSee('Salin teks bio Instagram')
            ->assertSee('Salin pesan WhatsApp')
            ->assertSee($this->link());

        $this->actingAs($this->member('manajer'))->get(route('owner.booking-page'))->assertOk();
        $this->actingAs($this->member('kasir'))->get(route('owner.booking-page'))->assertForbidden();
    }

    public function test_appearance_previews_only_active_services_of_the_current_tenant(): void
    {
        Service::factory()->create([
            'idtenant' => $this->tenant->id, 'namalayanan' => 'Foto Pratinjau', 'is_active' => true,
            'harga' => 175000, 'durasi' => 45,
        ]);
        Service::factory()->create([
            'idtenant' => $this->tenant->id, 'namalayanan' => 'Layanan Tidak Aktif', 'is_active' => false,
        ]);
        Service::factory()->create([
            'idtenant' => Tenant::factory()->create()->id, 'namalayanan' => 'Layanan Tenant Lain', 'is_active' => true,
        ]);

        $this->actingAs($this->owner)->get(route('owner.booking-page', ['section' => 'tampilan']))
            ->assertOk()->assertSee('Foto Pratinjau')->assertSee('Rp175.000')->assertSee('45 menit')
            ->assertDontSee('Layanan Tidak Aktif')->assertDontSee('Layanan Tenant Lain');
    }

    public function test_tampilan_offers_three_templates_and_marks_the_one_matching_the_saved_look(): void
    {
        // D-028: Rapi = membulat + garis tepi + Inter.
        $this->tenant->forceFill(['button_style' => 'rounded', 'card_style' => 'outline', 'font_family' => 'Inter'])->save();

        $this->actingAs($this->owner)->get(route('owner.booking-page', ['section' => 'tampilan']))
            ->assertOk()
            ->assertSeeInOrder(['Modern', 'Rapi', 'Tegas'])
            ->assertSee('data-template="rapi" aria-pressed="true"', false)
            ->assertSee('data-template="modern" aria-pressed="false"', false)
            ->assertSee('data-template="tegas" aria-pressed="false"', false)
            ->assertSee('Membulat · Garis tepi · Inter');

        $this->tenant->forceFill(['font_family' => 'Lora'])->save();

        $this->actingAs($this->owner)->get(route('owner.booking-page', ['section' => 'tampilan']))
            ->assertOk()->assertSeeText('Dipakai: Kustom')
            ->assertSee('data-template="modern" aria-pressed="false"', false)
            ->assertSee('data-template="rapi" aria-pressed="false"', false)
            ->assertSee('data-template="tegas" aria-pressed="false"', false);
    }

    public function test_the_colour_preview_matches_the_storefront_and_rejects_anything_but_a_colour(): void
    {
        $this->tenant->forceFill(['theme_color' => '#F59E0B'])->save();
        $style = StorefrontBranding::colorStyle(StorefrontBranding::for($this->tenant));

        $this->actingAs($this->owner)->getJson(route('owner.booking-page.appearance.colors', ['color' => '#f59e0b']))
            ->assertOk()->assertJsonPath('style', $style)
            ->assertJsonPath('note', fn (string $note): bool => str_contains($note, 'lebih tua'));
        $this->get('/'.$this->tenant->slug)->assertOk()->assertSee($style, false);

        $this->getJson(route('owner.booking-page.appearance.colors', ['color' => 'red;}body{']))->assertJsonValidationErrors('color');
    }

    public function test_the_page_stays_hidden_until_the_module_is_released(): void
    {
        config(['modules.booking-page' => 'hidden']);

        $this->actingAs($this->owner)->get(route('owner.booking-page'))->assertNotFound();
    }

    public function test_ac_hbk_02_the_qr_code_and_poster_encode_the_current_booking_link(): void
    {
        $expected = (new Writer(new ImageRenderer(new RendererStyle(320, 2), new SvgImageBackEnd)))->writeString($this->link());

        $this->actingAs($this->owner)->get(route('owner.booking-page.qr'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertDownload('qr-studio-cahaya.svg');
        $this->assertSame($expected, $this->get(route('owner.booking-page.qr'))->streamedContent());

        $this->tenant->update(['slug' => 'studio-cahaya-baru']);
        $renamed = (new Writer(new ImageRenderer(new RendererStyle(320, 2), new SvgImageBackEnd)))->writeString($this->link());
        $this->assertSame($renamed, $this->get(route('owner.booking-page.qr'))->streamedContent());

        $this->get(route('owner.booking-page.poster'))
            ->assertOk()
            ->assertSee('Studio Cahaya')
            ->assertSee($this->link())
            ->assertSee($renamed, false);
    }

    public function test_ac_hbk_01_a_change_saved_in_tampilan_appears_on_the_public_booking_page(): void
    {
        $logo = $this->asset(category: 'logo');
        $cover = $this->asset(category: 'cover');

        $this->actingAs($this->owner)->post(route('owner.booking-page.appearance'), [
            'theme_color' => '#0F766E',
            'button_style' => 'pill',
            'card_style' => 'outline',
            'font_family' => 'Poppins',
            'logo_asset_id' => $logo->id,
            'cover_asset_id' => $cover->id,
        ])->assertRedirect(route('owner.booking-page', ['section' => 'tampilan']))->assertSessionHasNoErrors();

        $this->post(route('owner.settings.profile'), [
            'namabisnis' => $this->tenant->namabisnis,
            'jenisbisnis' => $this->tenant->jenisbisnis,
            'nomorhp' => $this->tenant->nomorhp,
            'alamat' => $this->tenant->alamat,
            'deskripsi' => 'Studio foto keluarga di Bandung.',
        ])->assertSessionHasNoErrors();

        auth()->logout();
        $this->get('/studio-cahaya')
            ->assertOk()
            ->assertSee('--sf-primary: #0F766E', false)
            ->assertSee('family=Poppins', false)
            ->assertSee('9999px', false)
            ->assertSee(Storage::url($logo->file_path), false)
            ->assertSee(Storage::url($cover->file_path), false)
            ->assertSee('Studio foto keluarga di Bandung.');
    }

    public function test_storefront_writes_customer_tokens_for_the_saved_button_and_card_style(): void
    {
        $this->tenant->forceFill(['theme_color' => '#F59E0B', 'button_style' => 'pill', 'card_style' => 'outline', 'font_family' => 'Inter'])->save();
        app(GetStorefrontTenant::class)->forget((int) $this->tenant->id);

        $this->get('/studio-cahaya')
            ->assertOk()
            ->assertSee('--sf-cover: #F59E0B;', false)
            ->assertSee('--sf-on-cover: #17151F;', false)
            ->assertSee('--sf-primary: #C47D06;', false)
            ->assertSee('--sf-on-primary: #17151F;', false)
            ->assertSee('--sf-primary-text: #955E02;', false)
            ->assertSee('--sf-radius-control: 9999px;', false)
            ->assertSee('--sf-radius-card: 24px;', false)
            ->assertSee('--sf-radius-card-small: 18px;', false)
            ->assertSee('--sf-shadow-card: 0 0 0 1.5px #D5D3DC;', false)
            ->assertSee('--sf-shadow-raised: 0 0 0 1.5px #D5D3DC;', false)
            ->assertSee("--sf-font: 'Inter';", false)
            ->assertSee('family=Inter:wght@400;500;600;700&', false)
            ->assertSee('data-button-style="pill"', false)
            ->assertSee('data-card-style="outline"', false);
    }

    public function test_the_header_pattern_follows_the_business_type_until_the_owner_chooses_one(): void
    {
        $other = Tenant::factory()->create(['slug' => 'klinik-lain', 'jenisbisnis' => 'Klinik']);
        Service::factory()->create(['idtenant' => $other->id, 'is_active' => true]);
        $this->tenant->forceFill(['jenisbisnis' => 'Studio Musik'])->save();

        $this->get('/studio-cahaya')->assertOk()->assertSee('data-pattern="sound"', false);

        $this->actingAs($this->owner)->post(route('owner.booking-page.appearance'), ['header_pattern' => 'waves'])->assertSessionHasNoErrors();
        $this->assertSame('waves', $this->tenant->fresh()->header_pattern);
        $this->get('/studio-cahaya')->assertOk()->assertSee('data-pattern="waves"', false)->assertDontSee('data-pattern="sound"', false);
        $this->get('/klinik-lain')->assertOk()->assertSee('data-pattern="plus"', false);

        $this->post(route('owner.booking-page.appearance'), ['header_pattern' => 'auto'])->assertSessionHasNoErrors();
        $this->assertNull($this->tenant->fresh()->header_pattern);
        $this->get('/studio-cahaya')->assertOk()->assertSee('data-pattern="sound"', false);
    }

    public function test_tampilan_offers_every_header_pattern_and_marks_the_saved_one(): void
    {
        $page = fn (): string => (string) $this->actingAs($this->owner)->get(route('owner.booking-page', ['section' => 'tampilan']))->assertOk()->getContent();

        foreach (['auto', ...array_keys(HeaderPattern::PATTERNS)] as $pattern) {
            $this->assertStringContainsString('data-pattern-choice="'.$pattern.'"', $page());
        }
        $this->assertMatchesRegularExpression('/name="header_pattern" value="auto"[^>]*checked/', $page());

        $this->tenant->forceFill(['header_pattern' => 'court'])->save();

        $this->assertMatchesRegularExpression('/name="header_pattern" value="court"[^>]*checked/', $page());
        $this->assertDoesNotMatchRegularExpression('/name="header_pattern" value="auto"[^>]*checked/', $page());
    }

    public function test_an_unknown_header_pattern_is_refused_and_saving_other_settings_keeps_the_choice(): void
    {
        $this->tenant->forceFill(['header_pattern' => 'road'])->save();

        $this->actingAs($this->owner)->post(route('owner.booking-page.appearance'), ['header_pattern' => '"><script>'])->assertSessionHasErrors('header_pattern');
        $this->post(route('owner.booking-page.appearance'), ['theme_color' => '#0F766E'])->assertSessionHasNoErrors();

        $this->assertSame('road', $this->tenant->fresh()->header_pattern);
    }

    public function test_appearance_values_are_validated_so_nothing_is_injected_into_the_storefront(): void
    {
        $this->actingAs($this->owner)->post(route('owner.booking-page.appearance'), [
            'theme_color' => 'red;} body{display:none',
            'button_style' => 'blob',
            'card_style' => 'glass',
            'font_family' => 'Comic"; } *{',
        ])->assertSessionHasErrors(['theme_color', 'button_style', 'card_style', 'font_family']);

        $this->tenant->forceFill(['theme_color' => 'red;}body{x', 'font_family' => 'Bad"}', 'button_style' => 'rounded-full', 'card_style' => 'bordered'])->save();
        app(GetStorefrontTenant::class)->forget((int) $this->tenant->id);
        auth()->logout();
        $html = (string) $this->get('/studio-cahaya')->assertOk()->getContent();
        $this->assertStringNotContainsString('red;}body{x', $html);
        $this->assertStringNotContainsString('Bad"}', $html);
        $this->assertStringContainsString('9999px', $html);
    }

    public function test_ac_hbk_05_images_are_stored_per_business_and_no_business_picks_another_businesss_image(): void
    {
        $this->actingAs($this->owner)->post(route('owner.booking-page.media.store'), [
            'file' => UploadedFile::fake()->image('logo.png', 200, 200),
            'title' => 'Logo baru',
            'category' => 'logo',
        ])->assertSessionHasNoErrors();
        $mine = Asset::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->firstOrFail();
        $this->assertStringStartsWith("tenants/{$this->tenant->id}/assets/", $mine->file_path);
        Storage::disk('public')->assertExists($mine->file_path);

        $other = Tenant::factory()->create();
        $foreign = $this->asset($other, 'logo');

        $this->post(route('owner.booking-page.appearance'), ['logo_asset_id' => $foreign->id])->assertSessionHasErrors('logo_asset_id');
        $this->assertNull($this->tenant->fresh()->logo_path);
        $this->delete(route('owner.booking-page.media.destroy', $foreign->id))->assertNotFound();
        $this->post(route('owner.services.store'), [
            'namalayanan' => 'Foto', 'harga' => 1000, 'durasi' => 60, 'image_asset_id' => $foreign->id,
        ])->assertSessionHasErrors('image_asset_id');

        $this->get(route('owner.booking-page', ['section' => 'galeri']))->assertSee('Logo baru')->assertDontSee($foreign->file_path);
    }

    public function test_gallery_upload_is_validated(): void
    {
        $this->actingAs($this->owner)->post(route('owner.booking-page.media.store'), [
            'file' => UploadedFile::fake()->create('besar.png', 10241, 'image/png'),
            'category' => 'banner',
        ])->assertSessionHasErrors(['category', 'file' => 'Gambar ini lebih besar dari 10 MB. Kecilkan dulu, lalu coba lagi.']);

        $this->post(route('owner.booking-page.media.store'), [
            'file' => UploadedFile::fake()->create('script.svg', 2, 'image/svg+xml'),
        ])->assertSessionHasErrors('file');
        $this->assertSame(0, Asset::withoutGlobalScopes()->count());
    }

    public function test_deleting_an_image_in_use_asks_for_confirmation_and_clears_the_references(): void
    {
        $logo = $this->asset(category: 'logo');
        $service = Service::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->firstOrFail();
        $service->update(['image_url' => $logo->file_path]);
        $this->tenant->update(['logo_path' => $logo->file_path]);

        $this->actingAs($this->owner)->delete(route('owner.booking-page.media.destroy', $logo->id))
            ->assertSessionHasErrors('asset');
        $this->assertDatabaseHas('assets', ['id' => $logo->id]);

        $this->delete(route('owner.booking-page.media.destroy', $logo->id), ['confirm' => '1'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('owner.booking-page', ['section' => 'galeri']));
        $this->assertDatabaseMissing('assets', ['id' => $logo->id]);
        $this->assertNull($this->tenant->fresh()->logo_path);
        $this->assertNull($service->fresh()->image_url);
        Storage::disk('public')->assertMissing($logo->file_path);
    }

    public function test_layanan_picks_from_and_uploads_into_the_gallery(): void
    {
        $picked = $this->asset(category: 'service');
        $category = Category::create(['idtenant' => $this->tenant->id, 'name' => 'Umum']);

        $this->actingAs($this->owner)->post(route('owner.services.store'), [
            'namalayanan' => 'Dari galeri', 'harga' => 1000, 'durasi' => 60, 'idcategory' => $category->id, 'image_asset_id' => $picked->id,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('services', ['namalayanan' => 'Dari galeri', 'image_url' => $picked->file_path]);

        $this->post(route('owner.services.store'), [
            'namalayanan' => 'Unggah baru', 'harga' => 1000, 'durasi' => 60, 'cover_image' => UploadedFile::fake()->image('foto.jpg'),
        ])->assertSessionHasNoErrors();
        $uploaded = Service::withoutGlobalScopes()->where('namalayanan', 'Unggah baru')->firstOrFail();
        $this->assertDatabaseHas('assets', ['idtenant' => $this->tenant->id, 'category' => 'service', 'file_path' => $uploaded->image_url]);

        $this->get(route('owner.services.create'))->assertSee('name="image_asset_id"', false);
    }

    public function test_old_appearance_and_assets_paths_redirect(): void
    {
        $this->actingAs($this->owner)->get('/owner/settings/appearance')->assertStatus(301)->assertRedirect(route('owner.booking-page', ['section' => 'tampilan']));
        $this->get('/owner/settings/assets')->assertStatus(301)->assertRedirect(route('owner.booking-page', ['section' => 'galeri']));
    }
}
