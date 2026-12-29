<?php

namespace App\Providers;

use App\Actions\Customer\GetCustomerPanel;
use App\Actions\CustomerAccess\CustomerAccessLinks;
use App\Actions\Owner\GetOwnerShell;
use App\Actions\Payout\GetPayoutExamples;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Actions\Subscription\GetPublicPlanCards;
use App\Actions\Subscription\TenantHasFeature;
use App\Actions\Team\TeamNotificationAccess;
use App\Actions\Tenant\GetStorefrontTenant;
use App\Contracts\Payments\PaymentGatewayInterface;
use App\Domain\EarlyAccess\EarlyAccessWindow;
use App\Domain\Integrations\BookingIntegrationEvent;
use App\Domain\Modules\ModuleRelease;
use App\Domain\Notifications\NotificationPreferences;
use App\Domain\Tenant\CustomDomain;
use App\Http\Middleware\LimitPayoutAccountChanges;
use App\Infrastructure\Payments\PaymentGatewayManager;
use App\Jobs\DeliverGoogleCalendarEvent;
use App\Models\AdditionalItem;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\OwnerBlockedDate;
use App\Models\OwnerIntegration;
use App\Models\OwnerPayout;
use App\Models\Payment;
use App\Models\PeakHourRule;
use App\Models\Review;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\SpecialDatePrice;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\TenantPayoutAccount;
use App\Models\Unit;
use App\Models\User;
use App\Models\Voucher;
use App\Observers\BookingIntegrationObserver;
use App\Policies\TenantResourcePolicy;
use App\Support\AccountMailLinks;
use App\Support\CustomerBookingRoutes;
use App\Support\Initials;
use App\Support\Letter;
use App\Support\RequestMemo;
use App\Support\StorefrontBranding;
use App\Support\TenantActor;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantActor::class);
        $this->app->scoped(TenantContext::class, function () {
            return new TenantContext;
        });

        $this->app->singleton(PaymentGatewayManager::class, function () {
            return new PaymentGatewayManager;
        });

        $this->app->bind(PaymentGatewayInterface::class, function ($app) {
            return $app->make(PaymentGatewayManager::class)->driver();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(RequestHandled::class, fn (RequestHandled $event) => RequestMemo::close($event->request));
        $this->configurePasswordPolicy();

        // Values placed in a mail are plain text: names typed by customers never become links or images.
        Markdown::withSecuredEncoding();

        RateLimiter::for('current-password', fn (Request $request): Limit => Limit::perMinute(5)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
            ->response(fn (Request $request, array $headers): Response => $request->routeIs('owner.payout-accounts.*')
                ? LimitPayoutAccountChanges::refuse($request, 'Terlalu banyak percobaan. Tunggu sebentar, lalu coba lagi.', (int) ($headers['Retry-After'] ?? 60))
                : throw new ThrottleRequestsException('Too Many Attempts.', null, $headers)));

        // One order per device is counted on its own, so customers who share an internet connection do not block each other (BQ-216).
        foreach (['customer-status' => 40, 'customer-private' => 60, 'customer-mutation' => 10] as $name => $perOrder) {
            RateLimiter::for($name, fn (Request $request): array => [
                Limit::perMinute($perOrder)->by($request->ip().'|'.implode('|', $request->route()->originalParameters())),
                Limit::perMinute($perOrder * 10)->by($request->ip()),
            ]);
        }

        Event::listen(DiagnosingHealth::class, function (DiagnosingHealth $event): void {
            $heartbeat = Cache::get('ops:scheduler-heartbeat');

            if ($heartbeat !== null && now()->timestamp - (int) $heartbeat > 300) {
                throw new \RuntimeException('Scheduler heartbeat is stale.');
            }
        });

        Event::listen(NotificationSending::class, function (NotificationSending $event): bool {
            if (! app(TeamNotificationAccess::class)->allows($event->notifiable, $event->notification)) {
                return false;
            }

            return $event->channel !== 'mail' || ! $event->notifiable instanceof User
                || NotificationPreferences::allowsMail($event->notifiable, $event->notification);
        });
        Gate::define('tenant-ability', fn (User $user, ?string $ability) => app(TenantResourcePolicy::class)->ability($user, $ability));
        foreach ([Booking::class, Service::class, Category::class, Schedule::class, OwnerBlockedDate::class, Customer::class, Review::class, OwnerPayout::class, TenantPayoutAccount::class, Tenant::class, Asset::class, Voucher::class, AdditionalItem::class, Payment::class, Subscription::class, TenantMember::class, Unit::class, Staff::class, PeakHourRule::class, SpecialDatePrice::class] as $resource) {
            Gate::policy($resource, 'App\\Policies\\'.class_basename($resource).'Policy');
        }

        Booking::observe(BookingIntegrationObserver::class);
        Event::listen(BookingIntegrationEvent::class, function (BookingIntegrationEvent $event): void {
            if (ModuleRelease::state('integrations') !== 'released') {
                return;
            }

            if (app(TenantContext::class)->run($event->tenantId,
                fn (): bool => OwnerIntegration::whereNotNull('google_refresh_token')->exists())) {
                DeliverGoogleCalendarEvent::dispatch($event);
            }
        });

        Event::listen('eloquent.created: '.Booking::class, function (Booking $booking): void {
            BookingLog::record($booking->id, 'created', 'Booking dibuat.', [
                'actor' => request()->routeIs('customer.*') ? 'customer' : 'system',
            ]);
        });

        foreach ([Service::class, Category::class, Schedule::class, OwnerBlockedDate::class, Customer::class,
            Review::class, OwnerPayout::class, TenantPayoutAccount::class, Tenant::class,
            Asset::class, Voucher::class, AdditionalItem::class, Payment::class, Subscription::class] as $record) {
            foreach (['created', 'updated', 'deleted'] as $event) {
                Event::listen("eloquent.{$event}: {$record}", fn ($model) => app(TenantActor::class)->record($model, $event));
            }
        }

        View::composer(['components.public.landing.pricing', 'components.public.landing.faq'], fn ($view) => $view->with(app(GetPublicPlanCards::class)->execute(auth()->user())));
        View::composer(['components.public.landing.early-access', 'components.public.landing.account-action', 'components.public.landing.navbar', 'components.public.landing.demo', 'components.public.landing.how', 'components.public.landing.pricing'], fn ($view) => $view->with([
            'isOpen' => EarlyAccessWindow::isOpen(),
            'closesAtLabel' => EarlyAccessWindow::label(EarlyAccessWindow::closesAt()),
            'trialDays' => CreateTrialSubscription::DAYS,
        ]));
        View::composer('components.public.landing.payout', fn ($view) => $view->with('examples', app(GetPayoutExamples::class)->execute()));

        // Design A pages (BQ-165) draw the business hero themselves, so they get the same display data as the shell.
        View::composer(['customer.layouts.booking-shell', 'customer.booking.service-selection', 'customer.booking.schedule-selection', 'customer.booking.checkout', 'customer.booking.payment', 'customer.booking.invoice', 'customer.manage.details', 'customer.manage.reschedule', 'customer.manage.refund', 'customer.landing'], function (\Illuminate\View\View $view): void {
            $data = $view->getData();
            $tenant = $data['tenant'] ?? null;
            if ($tenant instanceof Tenant) {
                $view->with([
                    'branding' => StorefrontBranding::for($tenant),
                    'businessInitials' => Initials::of($tenant->namabisnis),
                    'businessLogo' => $tenant->logo_path ? Storage::url($tenant->logo_path) : null,
                    'businessBanner' => $tenant->banner_path ? Storage::url($tenant->banner_path) : null,
                    'storefrontUrl' => CustomerBookingRoutes::url('customer.booking.program', $tenant->slug),
                    'merchantWaUrl' => $data['merchantWaUrl'] ?? GetCustomerPanel::whatsAppUrl(
                        (string) $tenant->nomorhp,
                        "Halo {$tenant->namabisnis}, saya butuh bantuan mengenai reservasi.",
                    ),
                ]);
            }
        });

        // D-032 point 4: the badge disappears from Basic+ on; pages without a business keep it.
        View::composer('customer.layouts.booking-shell', function (\Illuminate\View\View $view): void {
            $tenant = $view->getData()['tenant'] ?? null;
            $view->with('showBadge', ! $tenant instanceof Tenant || ! app(TenantHasFeature::class)->execute($tenant, 'no-badge'));
        });

        View::composer('errors.customer', function (\Illuminate\View\View $view): void {
            $data = $view->getData();
            $storefrontTenants = app(GetStorefrontTenant::class);
            $tenant = ($data['private'] ?? false) ? null : request()->attributes->get('storefront_tenant');
            $candidate = request()->segment(1);
            $slug = ($data['publicNotFound'] ?? false) && ! $tenant instanceof Tenant && is_string($candidate)
                && ! CustomDomain::isTenantHost(request()->getHost())
                && ! request()->is('manage', 'manage/*', 'access', 'access/*')
                ? $storefrontTenants->knownSlug($candidate)
                : null;
            $slugRoute = request()->routeIs('customer.booking.slug.*');
            $storefrontUrl = match (true) {
                ! $tenant instanceof Tenant => null,
                $slugRoute => CustomerBookingRoutes::canonical('customer.booking.program', ['slug_usaha' => $tenant->slug]),
                default => CustomerBookingRoutes::url('customer.booking.program', $tenant->slug),
            };
            $brandedTenant = $tenant instanceof Tenant && request()->routeIs('customer.booking.*')
                && $storefrontTenants->canBrandError($tenant, customDomain: ! $slugRoute)
                ? $tenant : null;

            $view->with([
                'branding' => $brandedTenant === null ? null : StorefrontBranding::for($brandedTenant),
                'businessName' => $brandedTenant === null ? 'BookQu' : $brandedTenant->namabisnis,
                'storefrontUrl' => ($brandedTenant !== null ? $storefrontUrl : null) ?? app(CustomerAccessLinks::class)->canonical('/'),
            ]);

            $isOwnerPage = request()->is('owner', 'owner/*') || (($data['owner'] ?? false) && auth()->check());

            $view->with('recoveryLabel', match (true) {
                $isOwnerPage => 'Kembali ke Beranda',
                $storefrontUrl !== null || $slug !== null => 'Lihat halaman booking',
                default => 'Kembali ke halaman utama',
            });

            $view->with('recoveryUrl', match (true) {
                $isOwnerPage => url('/owner/dashboard'),
                $storefrontUrl !== null => $storefrontUrl,
                $slug !== null => CustomerBookingRoutes::canonical('customer.booking.program', ['slug_usaha' => $slug]),
                default => url('/'),
            });
        });

        Carbon::setLocale(config('app.locale', 'id'));

        $this->buildMailedAuthLinksFromAppUrl();

        // The owner app shell (sidebar, top bar, phone navigation) is prepared once per request (BQ-128).
        View::composer('owner.layouts.app', function ($view): void {
            $view->with('shell', app(GetOwnerShell::class)->execute(auth()->user(), request()->route()?->getName()));
        });
    }

    /**
     * One password policy for every form that sets a password (SEC-5).
     *
     * Production also rejects passwords found in known breaches. The check sends
     * only the first five characters of the password's SHA-1 hash to the
     * Have I Been Pwned range API (k-anonymity) and passes when the API is
     * unreachable, so an outage never blocks sign-up or a password reset.
     */
    private function configurePasswordPolicy(): void
    {
        Password::defaults(fn (): Password => $this->app->isProduction()
            ? Password::min(8)->max(255)->uncompromised()
            : Password::min(8)->max(255));
    }

    /**
     * Password reset and email verification links are mailed from a web request, where URLs
     * follow the Host header. A forged Host would mail the reset token to the attacker's
     * host (BQ-173), so both links are built from APP_URL instead.
     */
    private function buildMailedAuthLinksFromAppUrl(): void
    {
        ResetPassword::createUrlUsing(fn (object $user, string $token): string => app(CustomerAccessLinks::class)
            ->canonical(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false)));

        ResetPassword::toMailUsing(fn (object $user, string $token): MailMessage => Letter::fromBookQu('Buat kata sandi baru untuk BookQu')
            ->preheader('Link berlaku '.config('auth.passwords.users.expire').' menit')
            ->accountPicture('kunci')
            ->title('Buat kata sandi baru', 'Tekan tombol ini untuk mengganti kata sandi akun BookQu Anda.')
            ->action('Buat kata sandi baru', app(CustomerAccessLinks::class)
                ->canonical(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false)))
            ->small('Link ini berlaku '.config('auth.passwords.users.expire').' menit. Tidak memintanya? Abaikan email ini, kata sandi Anda tidak berubah.')
            ->withFallbackLink()->toMail());

        VerifyEmail::createUrlUsing(fn (object $user): string => app(AccountMailLinks::class)
            ->signed('verification.verify', $user, (string) $user->getEmailForVerification()));

        VerifyEmail::toMailUsing(fn (object $user, string $url): MailMessage => Letter::fromBookQu('Verifikasi email Anda untuk BookQu')
            ->preheader('Satu langkah lagi, akun Anda siap dipakai')
            ->accountPicture('surat')
            ->title('Satu langkah lagi', 'Tekan tombol ini untuk memastikan email ini milik Anda.')
            ->action('Verifikasi email', $url)
            ->small('Tidak membuat akun BookQu? Abaikan email ini.')
            ->withFallbackLink()->toMail());
    }
}
