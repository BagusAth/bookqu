<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Domain\Subscription\SubscriptionState;
use App\Http\Controllers\EarlyAccessController;
use App\Models\EarlyAccessSignup;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * An early access sign-up fills the registration form of the same visitor (FR-PUBLIC-009, FR-SUB-015).
 */
class EarlyAccessRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const NOTICE = 'Premium gratis 30 hari menunggu Anda';

    private const OFFER = 'Ingin mencoba Premium gratis 30 hari dulu?';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo(CarbonImmutable::parse('2027-01-15 10:00:00', 'Asia/Jakarta'));
    }

    private function signUpForEarlyAccess(string $businessName = 'Bowo Barbershop'): void
    {
        $this->post('/early-access', [
            'full_name' => 'Bowo Santoso',
            'business_name' => $businessName,
            'business_type' => 'Pangkas rambut',
            'email' => 'bowo@example.com',
            'whatsapp_number' => '+62 812-3456-7890',
        ])->assertSessionHasNoErrors();
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function registration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Bowo Santoso',
            'email' => 'bowo@example.com',
            'nomorhp' => '081234567890',
            'nama_bisnis' => 'Bowo Barbershop',
            'jenis_bisnis' => 'Pangkas rambut',
            'alamat' => 'Jl. Merdeka 1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ], $overrides);
    }

    private function returnFromGoogle(string $email): void
    {
        Socialite::fake('google', (new GoogleUser)->map(['id' => 'google-123', 'name' => 'Budi Google', 'email' => $email])
            ->setRaw(['email_verified' => true]));
        $this->get(route('auth.google.callback'))->assertRedirect(route('auth.google.complete'));
    }

    /** @return array<string, string> field name => value in the form of the page */
    private function fieldValues(string $url): array
    {
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$this->get($url)->assertOk()->getContent());
        $values = [];
        foreach ($document->getElementsByTagName('input') as $input) {
            $values[$input->getAttribute('id')] = $input->getAttribute('value');
        }

        return $values;
    }

    public function test_register_form_is_filled_with_the_visitors_sign_up(): void
    {
        $this->signUpForEarlyAccess('Bowo "Rapi" <script>');

        $values = $this->fieldValues('/register');

        $this->assertSame('Bowo Santoso', $values['name']);
        $this->assertSame('bowo@example.com', $values['email']);
        $this->assertSame('Bowo "Rapi" <script>', $values['nama_bisnis']);
        $this->assertSame('Pangkas rambut', $values['jenis_bisnis']);
        $this->assertSame('081234567890', $values['nomorhp']);
        $this->assertSame('', $values['alamat']);
    }

    public function test_a_refused_registration_keeps_what_the_visitor_typed(): void
    {
        $this->signUpForEarlyAccess();
        $this->from('/register')->post('/register', $this->registration([
            'name' => 'Bowo Baru', 'email' => 'lain@example.com', 'nama_bisnis' => '', 'password_confirmation' => 'different',
        ]))->assertRedirect('/register')->assertSessionHasErrors(['nama_bisnis', 'password']);

        $values = $this->fieldValues('/register');

        $this->assertSame('Bowo Baru', $values['name']);
        $this->assertSame('lain@example.com', $values['email']);
        $this->assertSame('', $values['nama_bisnis'], 'A field the visitor emptied stays empty.');
    }

    public function test_registering_with_the_signed_up_email_starts_premium_and_forgets_the_sign_up(): void
    {
        $this->signUpForEarlyAccess();
        $this->get('/register?plan=premium')->assertOk()
            ->assertSee(self::NOTICE)
            ->assertSee('Buat akun dengan email yang Anda daftarkan, bowo@example.com, supaya Premium langsung aktif.')
            ->assertDontSee('Paket Terpilih')
            ->assertDontSee(self::OFFER);

        $this->post('/register', $this->registration())->assertRedirect('/email/verify')
            ->assertSessionMissing(EarlyAccessController::PREFILL_KEY);

        $tenant = Tenant::where('iduser', User::where('email', 'bowo@example.com')->value('id'))->firstOrFail();
        $subscription = Subscription::withoutGlobalScopes()->where('idtenant', $tenant->id)->firstOrFail();
        $this->assertSame(SubscriptionState::STATUS_TRIAL, $subscription->status);
        $this->assertSame('premium', $subscription->plan->namapaket);
        $this->assertSame(now()->addDays(CreateTrialSubscription::DAYS)->toDateString(), $subscription->trial_berakhir->toDateString());
    }

    public function test_the_next_person_on_the_browser_does_not_see_the_sign_up_after_someone_signs_out(): void
    {
        $this->signUpForEarlyAccess();
        User::factory()->create(['email' => 'lama@example.com', 'password' => 'password123', 'role' => 'owner']);
        $this->post('/login', ['email' => 'lama@example.com', 'password' => 'password123'])->assertSessionHasNoErrors();
        $this->assertAuthenticated();

        $this->post('/logout');

        $this->assertGuest();
        $this->get('/register')->assertOk()->assertDontSee('bowo@example.com')->assertDontSee('Bowo Barbershop');
    }

    public function test_early_access_of_another_email_is_never_revealed(): void
    {
        EarlyAccessSignup::factory()->create(['email' => 'orang@example.com']);

        $this->get('/register?email=orang@example.com')->assertOk()->assertDontSee(self::NOTICE)->assertDontSee('orang@example.com');

        $this->from('/register')->post('/register', $this->registration(['email' => 'orang@example.com', 'alamat' => '']));
        $this->get('/register')->assertOk()->assertSee('orang@example.com')->assertDontSee(self::NOTICE);
    }

    /** @return array<string, array{string, bool}> */
    public static function plans(): array
    {
        return ['premium' => ['premium', true], 'basic plus' => ['basic-plus', true], 'basic' => ['basic', false]];
    }

    #[DataProvider('plans')]
    public function test_a_paid_plan_choice_offers_early_access_while_it_is_open(string $plan, bool $offered): void
    {
        $response = $this->get('/register?plan='.$plan)->assertOk()->assertSee('Paket Terpilih');

        $offered
            ? $response->assertSee(self::OFFER)->assertSee('href="'.route('early-access').'#daftar"', false)
            : $response->assertDontSee(self::OFFER);
        $this->get('/register')->assertDontSee(self::OFFER);
    }

    public function test_nothing_about_early_access_shows_after_it_closed(): void
    {
        $this->signUpForEarlyAccess();
        $this->travelTo(CarbonImmutable::parse('2027-01-31 23:59:00', 'Asia/Jakarta'));
        // The session outlives the jump in time, so only the closing decides what shows.
        $this->withSession([EarlyAccessController::PREFILL_KEY => [
            'full_name' => 'Bowo Santoso', 'business_name' => 'Bowo Barbershop', 'business_type' => 'Pangkas rambut',
            'email' => 'bowo@example.com', 'whatsapp_number' => '081234567890',
        ]]);

        $this->get('/register?plan=premium')->assertOk()
            ->assertSee('value="Bowo Barbershop"', false)
            ->assertSee('Paket Terpilih')
            ->assertDontSee(self::NOTICE)
            ->assertDontSee(self::OFFER);
    }

    public function test_google_form_fills_only_the_business_and_warns_about_a_different_email(): void
    {
        $this->signUpForEarlyAccess();
        $this->returnFromGoogle('budi@example.com');

        $values = $this->fieldValues(route('auth.google.complete'));
        $this->assertSame('Budi Google', $values['name']);
        $this->assertSame('budi@example.com', $values['email']);
        $this->assertSame('Bowo Barbershop', $values['nama_bisnis']);
        $this->assertSame('Pangkas rambut', $values['jenis_bisnis']);
        $this->assertSame('081234567890', $values['nomorhp']);
        $this->get(route('auth.google.complete'))
            ->assertSee('Premium gratis 30 hari berlaku untuk bowo@example.com, bukan untuk akun Google ini.')
            ->assertDontSee(self::NOTICE);
    }

    public function test_google_registration_with_the_signed_up_email_starts_premium_and_forgets_the_sign_up(): void
    {
        $this->signUpForEarlyAccess();
        $this->returnFromGoogle('Bowo@Example.com');
        $this->get(route('auth.google.complete'))->assertOk()->assertSee(self::NOTICE)->assertDontSee('bukan untuk akun Google ini');

        $this->post(route('auth.google.complete.store'), $this->registration())->assertRedirect(route('owner.dashboard'))
            ->assertSessionMissing(EarlyAccessController::PREFILL_KEY);

        $this->assertSame(SubscriptionState::STATUS_TRIAL, Subscription::withoutGlobalScopes()->firstOrFail()->status);
    }

    public function test_google_form_without_an_early_access_sign_up_shows_no_notice(): void
    {
        $this->returnFromGoogle('budi@example.com');

        $this->get(route('auth.google.complete'))->assertOk()->assertDontSee('Premium gratis');
    }
}
