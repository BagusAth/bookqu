<?php

namespace Tests\Feature\Team;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Domain\Team\TenantPermission;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use App\Notifications\AccountEmailChangedNotification;
use App\Notifications\AccountSecurityNotification;
use App\Notifications\AdminTwoFactorChangedNotification;
use App\Notifications\ConfirmNewEmailNotification;
use App\Notifications\EarlyAccessSignupNotification;
use App\Notifications\NewPayoutRequestNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * BQ-182: messages reach the mailer through the real NotificationSending listener.
 * Notification::fake() skips that listener, so this class must not use it.
 */
class TeamNotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    /** Sent to platform admins or to a bare mail address, never to a team member. */
    private const array NOT_FOR_TEAM_MEMBERS = [
        AccountEmailChangedNotification::class,
        AccountSecurityNotification::class,
        ConfirmNewEmailNotification::class,
        EarlyAccessSignupNotification::class, // to the visitor who signed up, before an account exists
        AdminTwoFactorChangedNotification::class,
        NewPayoutRequestNotification::class,
    ];

    private User $owner;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-16 07:00:00', 'Asia/Jakarta'));
        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now(), 'password' => 'secret123']);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id]);
        app(CreateTrialSubscription::class)->execute($this->tenant);
    }

    public function test_the_owner_is_mailed_when_a_payout_account_is_added_and_removed(): void
    {
        $this->actingAs($this->owner)->post('/owner/payout-accounts', [
            'bank_kode' => 'BCA', 'nomor_rekening' => '1234567890',
            'nama_pemilik_rekening' => 'Pemilik Toko', 'current_password' => 'secret123',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame([[$this->owner->email, 'Rekening pencairan BookQu Anda berubah']], $this->sentMail());

        $account = $this->tenant->payoutAccounts()->withoutGlobalScopes()->sole();
        $this->delete('/owner/payout-accounts/'.$account->id, ['current_password' => 'secret123'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertCount(2, $this->sentMail());
    }

    public function test_the_weekly_summary_is_mailed_to_the_owner_only(): void
    {
        TenantMember::factory()->create(['idtenant' => $this->tenant->id, 'role' => 'manajer']);

        $this->artisan('owners:weekly-summary')->assertSuccessful();

        $sent = $this->sentMail();
        $this->assertCount(1, $sent);
        $this->assertSame($this->owner->email, $sent[0][0]);
        $this->assertStringStartsWith('Minggu lalu: Rp0', $sent[0][1]);
    }

    public function test_every_notification_class_is_mapped_to_an_ability_or_listed_as_not_for_team_members(): void
    {
        $classes = array_map(
            fn (\SplFileInfo $file): string => 'App\\Notifications\\'.$file->getBasename('.php'),
            File::files(app_path('Notifications')),
        );
        $map = TenantPermission::notificationMap();

        $this->assertEqualsCanonicalizing(
            $classes,
            [...array_keys($map), ...self::NOT_FOR_TEAM_MEMBERS],
            'Add a new notification to TenantPermission::notificationMap(), otherwise it is never delivered to a team member.',
        );
        foreach ($map as $class => $ability) {
            $this->assertTrue(TenantPermission::allowsRole('pemilik', $ability), $class);
        }
    }

    /** @return list<array{string, string}> recipient and subject of each sent mail */
    private function sentMail(): array
    {
        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);

        return array_values($transport->messages()->map(fn ($message): array => [
            $message->getEnvelope()->getRecipients()[0]->getAddress(),
            (string) $message->getOriginalMessage()->getSubject(),
        ])->all());
    }
}
