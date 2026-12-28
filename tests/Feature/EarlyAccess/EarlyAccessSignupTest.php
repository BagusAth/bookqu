<?php

declare(strict_types=1);

namespace Tests\Feature\EarlyAccess;

use App\Models\EarlyAccessSignup;
use App\Models\User;
use App\Notifications\EarlyAccessSignupNotification;
use App\Support\ReservedTenantSlugs;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Early access page and sign-up form (BQ-175, FR-PUBLIC-009).
 */
class EarlyAccessSignupTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Bowo Santoso',
            'business_name' => 'Bowo Barbershop',
            'business_type' => 'Barbershop',
            'email' => 'bowo@example.com',
            'whatsapp_number' => '081234567890',
        ], $overrides);
    }

    public function test_page_renders_every_section_with_seo_markup(): void
    {
        $response = $this->get('/early-access');

        $response->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('early-access').'">', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<meta property="og:title"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('action="'.route('early-access.store').'"', false)
            ->assertSeeInOrder(['id="hero-title"', 'id="daftar"', 'id="langkah-title"', 'href="'.route('demo').'"', 'id="faq-title"'], false);

        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_sign_up_sends_one_confirmation_without_the_typed_names(): void
    {
        $this->travelTo('2026-12-28 10:00:00');
        Notification::fake();
        $payload = $this->validPayload(['business_name' => 'https://jahat.example']);

        $this->post('/early-access', $payload);
        $this->post('/early-access', $payload)->assertSessionHasErrors('email');

        Notification::assertSentOnDemandTimes(EarlyAccessSignupNotification::class, 1);
        Notification::assertSentOnDemand(EarlyAccessSignupNotification::class, function (EarlyAccessSignupNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool {
            $mail = $notification->toMail($notifiable);
            $text = implode(' ', [...$mail->introLines, ...$mail->outroLines]);

            return $notifiable->routes['mail'] === 'bowo@example.com'
                && $mail->actionUrl === route('register')
                && str_contains($text, '31 Januari 2027 pukul 23.59 WIB')
                && ! str_contains($text, 'jahat.example');
        });
    }

    public function test_sign_up_counts_when_the_confirmation_cannot_be_queued(): void
    {
        $this->travelTo('2026-12-28 10:00:00');
        Notification::shouldReceive('route')->andThrow(new \RuntimeException('queue down'));

        $this->post('/early-access', $this->validPayload())->assertSessionHas('early_access_registered');

        $this->assertDatabaseCount('early_access_signups', 1);
    }

    public function test_valid_sign_up_is_stored_normalized_and_confirmed(): void
    {
        $response = $this->post('/early-access', $this->validPayload([
            'full_name' => '  Bowo   Santoso ',
            'email' => ' Bowo@Example.COM ',
            'whatsapp_number' => '+62 812-3456-7890',
        ]));

        $response->assertRedirect(route('early-access').'#daftar')
            ->assertSessionHas('early_access_registered');
        $this->assertDatabaseHas('early_access_signups', [
            'full_name' => 'Bowo Santoso',
            'business_name' => 'Bowo Barbershop',
            'business_type' => 'Barbershop',
            'email' => 'bowo@example.com',
            'whatsapp_number' => '081234567890',
        ]);

        $this->get('/early-access')
            ->assertSee('Satu langkah lagi: buat akun')
            ->assertSeeInOrder(['Bowo Barbershop', 'bowo@example.com', 'href="'.route('register').'"'], false)
            ->assertDontSee('action="'.route('early-access.store').'"', false);

        // A refresh keeps the next step, until the account exists; a shared device can ask for the form.
        $this->get('/early-access')
            ->assertSeeInOrder(['Bowo Barbershop', 'bowo@example.com', 'href="'.route('register').'"'], false)
            ->assertDontSee('action="'.route('early-access.store').'"', false);
        $this->get('/early-access?baru=1')
            ->assertDontSee('bowo@example.com')
            ->assertSee('action="'.route('early-access.store').'"', false);

        $this->flushSession();
        $this->get('/early-access')
            ->assertDontSee('bowo@example.com')
            ->assertSee('action="'.route('early-access.store').'"', false);
    }

    public function test_every_field_is_required(): void
    {
        $this->post('/early-access', [])
            ->assertRedirect(route('early-access').'#daftar')
            ->assertSessionHasErrors(['full_name', 'business_name', 'business_type', 'email', 'whatsapp_number']);

        $this->assertDatabaseCount('early_access_signups', 0);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidFields(): array
    {
        return [
            'name too short' => ['full_name', 'Bo'],
            'name with digits' => ['full_name', 'Bowo 123'],
            'name too long' => ['full_name', str_repeat('a', 101)],
            'business name too long' => ['business_name', str_repeat('b', 151)],
            'business type too short' => ['business_type', 'B'],
            'email without domain' => ['email', 'bowo@'],
            'email too long' => ['email', str_repeat('a', 140).'@example.com'],
            'landline number' => ['whatsapp_number', '0241234567'],
            'too few digits' => ['whatsapp_number', '0812345'],
            'too many digits' => ['whatsapp_number', '08123456789012'],
            'letters in number' => ['whatsapp_number', '0812abc45678'],
        ];
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_input_is_rejected_and_kept_for_correction(string $field, string $value): void
    {
        [$keptField, $keptValue] = $field === 'business_name' ? ['business_type', 'Barbershop'] : ['business_name', 'Bowo Barbershop'];

        $this->post('/early-access', $this->validPayload([$field => $value]))
            ->assertSessionHasErrors($field)
            ->assertSessionHasInput($keptField, $keptValue);

        $this->assertDatabaseCount('early_access_signups', 0);
    }

    public function test_an_email_signs_up_only_once(): void
    {
        $signup = EarlyAccessSignup::factory()->create(['email' => 'bowo@example.com', 'full_name' => 'Pendaftar Lama', 'business_name' => 'Usaha Lama']);

        $this->post('/early-access', $this->validPayload(['email' => 'BOWO@example.com']))
            ->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar. Buat akun dengan email ini untuk mengaktifkan Premium.']);

        $this->followingRedirects()->post('/early-access', $this->validPayload(['email' => 'bowo@example.com']))
            ->assertSee('Email ini sudah terdaftar')
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee($signup->full_name)
            ->assertDontSee($signup->business_name);

        $this->assertDatabaseCount('early_access_signups', 1);
    }

    public function test_filled_honeypot_is_rejected(): void
    {
        $this->post('/early-access', $this->validPayload(['website' => 'https://spam.example']))
            ->assertSessionHasErrors('website');

        $this->assertDatabaseCount('early_access_signups', 0);
    }

    public function test_submissions_are_rate_limited_per_visitor(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/early-access', $this->validPayload(['email' => "bowo{$attempt}@example.com"]))->assertRedirect();
        }

        $this->post('/early-access', $this->validPayload(['email' => 'bowo6@example.com']))->assertTooManyRequests();
        $this->assertDatabaseCount('early_access_signups', 5);
    }

    public function test_page_is_listed_in_sitemap_and_reserved_from_tenant_slugs(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>'.route('early-access').'</loc>', false);

        $this->assertTrue(ReservedTenantSlugs::contains('early-access'));
    }

    public function test_landing_page_offers_early_access_to_guests_until_sign_ups_close(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-31 23:58:59', 'Asia/Jakarta'));
        $this->get('/')->assertOk()
            ->assertSee('id="early-access"', false)
            ->assertSee('href="'.route('early-access').'"', false)
            // The closing date stands on /early-access only.
            ->assertDontSee('31 Januari 2027');

        $this->travelTo(CarbonImmutable::parse('2027-01-31 23:59:00', 'Asia/Jakarta'));
        $this->get('/')->assertOk()->assertDontSee('id="early-access"', false);
    }

    public function test_landing_page_hides_the_early_access_offer_from_someone_with_an_account(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-15 10:00:00', 'Asia/Jakarta'));

        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertDontSee('id="early-access"', false);
    }

    public function test_sign_ups_close_by_themselves_at_the_announced_time(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-31 23:58:59', 'Asia/Jakarta'));
        $this->get('/early-access')->assertOk()->assertSee('31 Januari 2027 pukul 23.59 WIB')->assertSee('name="full_name"', false);
        $this->post('/early-access', $this->validPayload())->assertSessionHasNoErrors();

        $this->travelTo(CarbonImmutable::parse('2027-01-31 23:59:00', 'Asia/Jakarta'));
        // The last sign-up still sees the next step; every later visitor sees that sign-ups are closed.
        $this->get('/early-access')->assertOk()->assertSee('Satu langkah lagi: buat akun');
        $this->get('/early-access')->assertOk()->assertSee('Pendaftaran early access sudah ditutup')->assertDontSee('name="full_name"', false)->assertDontSee('href="#daftar"', false);
        $this->post('/early-access', $this->validPayload(['email' => 'telat@example.com']))->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('early_access_signups', ['email' => 'telat@example.com']);
    }
}
