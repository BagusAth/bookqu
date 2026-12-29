<?php

use App\Domain\Tenant\CustomDomain;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEarlyAccessController;
use App\Http\Controllers\Admin\AdminPayoutController;
use App\Http\Controllers\Admin\AdminRefundController;
use App\Http\Controllers\Admin\AdminSecurityController;
use App\Http\Controllers\Admin\AdminTrialCodeController;
use App\Http\Controllers\Admin\AdminTwoFactorController;
use App\Http\Controllers\Auth\AccountEmailController;
use App\Http\Controllers\Auth\AdminTwoFactorChallengeController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TeamInvitationController;
use App\Http\Controllers\Customer\BookingCheckoutController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\BookingManageController;
use App\Http\Controllers\Customer\BookingPaymentController;
use App\Http\Controllers\Customer\BookingScheduleController;
use App\Http\Controllers\Customer\CustomerAccessController;
use App\Http\Controllers\Customer\LandingPageController;
use App\Http\Controllers\EarlyAccessController;
use App\Http\Controllers\Owner\BookingCancellationController;
use App\Http\Controllers\Owner\OwnerAdditionalItemController;
use App\Http\Controllers\Owner\OwnerAnalyticsController;
use App\Http\Controllers\Owner\OwnerBalanceController;
use App\Http\Controllers\Owner\OwnerBookingController;
use App\Http\Controllers\Owner\OwnerBookingPageController;
use App\Http\Controllers\Owner\OwnerBookingPolicyController;
use App\Http\Controllers\Owner\OwnerCalendarController;
use App\Http\Controllers\Owner\OwnerCategoryController;
use App\Http\Controllers\Owner\OwnerCheckoutController;
use App\Http\Controllers\Owner\OwnerCustomerController;
use App\Http\Controllers\Owner\OwnerDashboardController;
use App\Http\Controllers\Owner\OwnerHelpController;
use App\Http\Controllers\Owner\OwnerIntegrationController;
use App\Http\Controllers\Owner\OwnerNotificationController;
use App\Http\Controllers\Owner\OwnerPasswordSetupController;
use App\Http\Controllers\Owner\OwnerPayoutAccountController;
use App\Http\Controllers\Owner\OwnerPriceRuleController;
use App\Http\Controllers\Owner\OwnerRecurringBookingController;
use App\Http\Controllers\Owner\OwnerRefundController;
use App\Http\Controllers\Owner\OwnerReviewController;
use App\Http\Controllers\Owner\OwnerScheduleController;
use App\Http\Controllers\Owner\OwnerServiceController;
use App\Http\Controllers\Owner\OwnerSettingController;
use App\Http\Controllers\Owner\OwnerShellController;
use App\Http\Controllers\Owner\OwnerSignInMethodController;
use App\Http\Controllers\Owner\OwnerStaffController;
use App\Http\Controllers\Owner\OwnerSubscriptionController;
use App\Http\Controllers\Owner\OwnerTeamController;
use App\Http\Controllers\Owner\OwnerUnitController;
use App\Http\Controllers\Owner\OwnerVoucherController;
use App\Http\Controllers\PublicCountController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Webhook\MidtransWebhookController;
use App\Http\Controllers\Webhook\SingaPayWebhookController;
use App\Http\Middleware\LimitPayoutAccountChanges;
use Illuminate\Support\Facades\Route;

// Record ids: digits only and short enough for an integer, so any other value is a plain 404.
Route::patterns(array_fill_keys([
    'id', 'slot', 'blockedDate', 'peakRule', 'specialDate', 'booking', 'cancellationId', 'refundRequestId', 'unit',
    'program', 'asset', 'payout', 'account', 'invitationId', 'memberId', 'refund', 'staff', 'signup', 'trialCode',
], '[0-9]{1,18}'));

Route::get('/', function () {
    return view('public.welcome');
});

Route::get('/kebijakan-privasi', function () {
    return view('public.privacy-policy');
})->name('privacy-policy');

Route::permanentRedirect('/privacy-policy', '/kebijakan-privasi');

Route::get('/syarat-ketentuan', function () {
    return view('public.terms-conditions');
})->name('terms-conditions');

Route::permanentRedirect('/terms-conditions', '/syarat-ketentuan');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Demo of the public home as a page of its own, to share as a link (FR-PUBLIC-005).
Route::view('/demo', 'public.demo')->name('demo');

// Early access sign-up page (BQ-175, FR-PUBLIC-009); declared before the `/{slug_usaha}` storefront.
Route::get('/early-access', [EarlyAccessController::class, 'show'])->name('early-access');
Route::post('/early-access', [EarlyAccessController::class, 'store'])->middleware('throttle:5,1,early-access:')->name('early-access.store');

// Totals per day of BookQu's own public pages; nothing about the visitor is stored.
Route::post('/hitung', [PublicCountController::class, 'store'])->middleware('throttle:30,1,public-count:')->name('public.count');

// ── Authentication Routes ──
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1,auth-login:')->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1,auth-register:')->name('register.store');
    // BQ-172 (FR-AUTH-009): sign in and register with Google.
    Route::prefix('auth/google')->middleware('throttle:10,1,auth-google:')->group(function () {
        Route::get('/lengkapi', [GoogleAuthController::class, 'complete'])->name('auth.google.complete');
        Route::post('/lengkapi', [GoogleAuthController::class, 'store'])->middleware('throttle:5,1,auth-register:')->name('auth.google.complete.store');
    });

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1,auth-password:')->name('password.email');

    // BQ-177 (D-031): second step of an admin sign-in; the admin is pending, not signed in.
    Route::prefix('admin/two-factor')->group(function () {
        Route::get('/challenge', [AdminTwoFactorChallengeController::class, 'create'])->name('admin.two-factor.challenge');
        Route::post('/challenge', [AdminTwoFactorChallengeController::class, 'store'])->middleware('throttle:10,1,admin-two-factor:')->name('admin.two-factor.challenge.store');
    });
});

// Open to signed-in users too: they confirm a Google account from the settings and open mailed password links (BQ-205).
Route::prefix('auth/google')->middleware('throttle:10,1,auth-google:')->group(function () {
    Route::get('/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});
Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:5,1,auth-password:')->name('password.store');
Route::post('/reset-password-update', [NewPasswordController::class, 'store'])->middleware('throttle:5,1,auth-password:')->name('password.update');

Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
    ->middleware('auth')
    ->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

// BQ-206: the new address of an account applies only when its owner, signed in, opens the mailed link.
Route::get('/email/ganti/{id}/{hash}', [AccountEmailController::class, 'confirm'])
    ->middleware(['auth', 'signed', 'throttle:6,1'])
    ->name('account.email.confirm');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::prefix('auth/undangan-tim')->middleware(['module:team', 'throttle:10,1,team-invite:'])->group(function () {
    Route::get('/', [TeamInvitationController::class, 'show'])->name('team-invitation.show');
    Route::post('/buka', [TeamInvitationController::class, 'exchange'])->name('team-invitation.exchange');
    Route::post('/terima', [TeamInvitationController::class, 'accept'])->name('team-invitation.accept');
    Route::post('/masuk', [TeamInvitationController::class, 'login'])->middleware('guest')->name('team-invitation.login');
});

// ── Owner Dashboard Routes ──
Route::prefix('owner')
    ->middleware(['auth', 'verified', 'role:owner', 'tenant', 'tenant.permission'])
    ->group(function () {
        Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('owner.dashboard');
        Route::get('/dashboard/polling', [OwnerDashboardController::class, 'pollingData'])->name('owner.dashboard.polling');
        Route::post('/dashboard/link-shared', [OwnerDashboardController::class, 'linkShared'])->name('owner.dashboard.link-shared');
        Route::get('/search', [OwnerShellController::class, 'search'])->middleware('throttle:60,1,owner-search')->name('owner.search');
        Route::get('/notifications', [OwnerNotificationController::class, 'index'])->name('owner.notifications');
        Route::post('/notifications/read-all', [OwnerNotificationController::class, 'markAllAsRead'])->name('owner.notifications.read-all');
        Route::post('/notifications/{id}/read', [OwnerNotificationController::class, 'markAsRead'])->whereUuid('id')->name('owner.notifications.read');
        Route::delete('/notifications/{id}', [OwnerNotificationController::class, 'destroy'])->whereUuid('id')->name('owner.notifications.destroy');
        // BQ-145 (owner-portal.md §8.17): Bantuan for every role, behind its module until released (ADR-0021).
        Route::get('/help', [OwnerHelpController::class, 'index'])->middleware('module:help')->name('owner.help');
        Route::patch('/settings/booking-policy', [OwnerBookingPolicyController::class, 'update'])->name('owner.settings.booking-policy');
        Route::patch('/settings/notification-preferences', [OwnerBookingPolicyController::class, 'notifications'])->name('owner.settings.notification-preferences');
        Route::get('/settings', [OwnerSettingController::class, 'index'])->name('owner.settings');
        Route::prefix('settings/team')->middleware('module:team')->group(function () {
            Route::get('/', [OwnerTeamController::class, 'index'])->name('owner.team.index');
            Route::post('/invitations', [OwnerTeamController::class, 'invite'])->middleware('throttle:10,60,owner-team-invite:')->name('owner.team.invite');
            Route::delete('/invitations/{invitationId}', [OwnerTeamController::class, 'revokeInvitation'])->name('owner.team.invitation-revoke');
            Route::patch('/members/{memberId}', [OwnerTeamController::class, 'change'])->name('owner.team.change');
            Route::delete('/members/{memberId}', [OwnerTeamController::class, 'revoke'])->name('owner.team.revoke');
        });
        Route::post('/profile/complete', [OwnerSettingController::class, 'storeProfile'])->name('owner.profile.complete');
        Route::post('/settings/profile', [OwnerSettingController::class, 'updateBusinessProfile'])->name('owner.settings.profile');
        Route::post('/settings/account/password-link', [OwnerPasswordSetupController::class, 'store'])->middleware('throttle:5,1,auth-password:')->name('owner.settings.account.password-link');
        Route::post('/settings/account/google-confirm', [OwnerSignInMethodController::class, 'confirmGoogle'])->middleware('throttle:10,1,auth-google:')->name('owner.settings.account.google-confirm');
        Route::post('/settings/account/password', [OwnerSignInMethodController::class, 'storePassword'])->middleware('throttle:5,1,auth-password:')->name('owner.settings.account.password');
        Route::delete('/settings/account/pending-email', [AccountEmailController::class, 'cancel'])->name('owner.settings.account.pending-email');
        Route::middleware('throttle:current-password')->group(function () {
            Route::delete('/settings/account/google', [OwnerSignInMethodController::class, 'disconnectGoogle'])->name('owner.settings.account.google');
            Route::post('/settings/account', [OwnerSettingController::class, 'updateAccount'])->name('owner.settings.account');
            Route::delete('/settings/account', [OwnerSettingController::class, 'deleteAccount'])->name('owner.settings.account.delete');
        });
        Route::post('/payouts', [OwnerBalanceController::class, 'store'])->middleware('module:balance')->name('owner.payouts.request');

        // ── Checkout Routes (tanpa owner.profile middleware, karena ini billing) ──
        Route::get('/checkout/{plan}', [OwnerCheckoutController::class, 'showCheckout'])->name('owner.checkout');
        Route::post('/checkout', [OwnerCheckoutController::class, 'processCheckout'])->name('owner.checkout.process');
        Route::get('/checkout/{payment:order_id}/payment', [OwnerCheckoutController::class, 'showPayment'])->name('owner.checkout.payment');
        Route::post('/checkout/{payment:order_id}/check-status', [OwnerCheckoutController::class, 'checkPaymentStatus'])->name('owner.checkout.check-status');
        Route::post('/checkout/{payment:order_id}/callback', [OwnerCheckoutController::class, 'handleCallback'])->name('owner.checkout.callback');
        Route::get('/checkout/{payment:order_id}/invoice', [OwnerCheckoutController::class, 'showInvoice'])->name('owner.checkout.invoice');

        Route::middleware('owner.profile')->group(function () {
            Route::get('/programs', [OwnerServiceController::class, 'legacyIndex'])->name('owner.services.legacy-programs');
            Route::get('/schedule', [OwnerScheduleController::class, 'index'])->name('owner.schedule');
            Route::post('/schedule/bulk-slots', [OwnerScheduleController::class, 'bulkStore'])->name('owner.schedule.bulk-store');
            Route::post('/schedule/selected-slots', [OwnerScheduleController::class, 'changeSelectedSlots'])->name('owner.schedule.slots.bulk');
            Route::patch('/schedule/slots/{slot}', [OwnerScheduleController::class, 'updateSlot'])->name('owner.schedule.slots.update');
            Route::delete('/schedule/slots/{slot}', [OwnerScheduleController::class, 'destroy'])->name('owner.schedule.slots.destroy');
            Route::post('/schedule/default-pricing', [OwnerScheduleController::class, 'updateDefaultPricing'])->name('owner.schedule.default-pricing');
            Route::post('/schedule/availability', [OwnerScheduleController::class, 'updateAvailability'])->name('owner.schedule.availability');
            Route::delete('/schedule/blocked-dates/{blockedDate}', [OwnerScheduleController::class, 'deleteBlockedDate'])->name('owner.schedule.blocked-dates.delete');
            Route::post('/schedule/bulk-slots/preview', [OwnerPriceRuleController::class, 'bulkPreview'])->name('owner.schedule.bulk-preview');
            Route::get('/schedule/runway', [OwnerPriceRuleController::class, 'runway'])->name('owner.schedule.runway');
            Route::put('/schedule/opening-hours', [OwnerPriceRuleController::class, 'saveOpeningHours'])->name('owner.schedule.opening-hours');
            Route::post('/schedule/peak-rules', [OwnerPriceRuleController::class, 'storePeakRule'])->name('owner.schedule.peak-rules.store');
            Route::put('/schedule/peak-rules/{peakRule}', [OwnerPriceRuleController::class, 'updatePeakRule'])->name('owner.schedule.peak-rules.update');
            Route::delete('/schedule/peak-rules/{peakRule}', [OwnerPriceRuleController::class, 'destroyPeakRule'])->name('owner.schedule.peak-rules.destroy');
            Route::post('/schedule/special-dates', [OwnerPriceRuleController::class, 'storeSpecialDate'])->name('owner.schedule.special-dates.store');
            Route::delete('/schedule/special-dates/{specialDate}', [OwnerPriceRuleController::class, 'destroySpecialDate'])->name('owner.schedule.special-dates.destroy');
            Route::get('/schedule/price-simulator', [OwnerPriceRuleController::class, 'simulate'])->name('owner.schedule.price-simulator');
            Route::post('/schedule/apply-base-price', [OwnerPriceRuleController::class, 'applyBasePrice'])->name('owner.schedule.apply-base-price');
            Route::get('/bookings/export', [OwnerBookingController::class, 'export'])->name('owner.bookings.export');
            Route::get('/bookings/{booking}/panel', [OwnerBookingController::class, 'panel'])->name('owner.bookings.panel');
            Route::get('/bookings', [OwnerBookingController::class, 'index'])->name('owner.bookings');
            Route::post('/bookings/{booking}/cancellation-requests', [BookingCancellationController::class, 'store'])->name('owner.bookings.cancellation-requests.store');
            Route::patch('/bookings/cancellation-requests/{cancellationId}', [BookingCancellationController::class, 'decide'])->name('owner.bookings.cancellation-requests.decide');
            Route::patch('/refunds/requests/{refundRequestId}', [OwnerRefundController::class, 'decide'])->name('owner.refunds.decide');
            Route::patch('/bookings/{booking}/status', [OwnerBookingController::class, 'updateStatus'])->name('owner.bookings.status');
            Route::post('/bookings/complete', [OwnerBookingController::class, 'completeMany'])->middleware('subscription:automation-basic')->name('owner.bookings.complete-many');
            Route::post('/bookings/walkin', [OwnerBookingController::class, 'walkinStore'])->name('owner.bookings.walkin');
            Route::post('/bookings/recurring/preview', [OwnerRecurringBookingController::class, 'preview'])->name('owner.bookings.recurring.preview');
            Route::post('/bookings/recurring', [OwnerRecurringBookingController::class, 'store'])->name('owner.bookings.recurring.store');
            Route::get('/bookings/catat', [OwnerBookingController::class, 'create'])->name('owner.bookings.create');
            Route::get('/bookings/walkin-slots', [OwnerShellController::class, 'walkInSlots'])->name('owner.bookings.walkin-slots');
            Route::get('/bookings/{booking}/available-slots', [OwnerBookingController::class, 'getAvailableSlots'])->name('owner.bookings.available-slots');
            Route::post('/bookings/{booking}/resend-link', [OwnerBookingController::class, 'resendLink'])->middleware('throttle:3,1,owner-resend-link:')->name('owner.bookings.resend-link');
            Route::post('/bookings/{booking}/replace-link', [OwnerBookingController::class, 'replaceLink'])->middleware('throttle:3,1,owner-replace-link:')->name('owner.bookings.replace-link');
            Route::post('/bookings/{booking}/reschedule', [OwnerBookingController::class, 'reschedule'])->name('owner.bookings.reschedule');
            // BQ-147 Laporan (owner-portal.md §8.13): Small sees a preview; the export needs Medium (AC-LAP-03).
            Route::get('/analytics', [OwnerAnalyticsController::class, 'index'])->name('owner.analytics')->middleware('module:reports');
            Route::get('/analytics/export', [OwnerAnalyticsController::class, 'export'])->name('owner.analytics.export')->middleware(['module:reports', 'subscription:analytics']);
            // BQ-152: units shared by services (Pro, FR-UNIT); hidden until the module is released
            Route::middleware(['module:units', 'subscription:units'])->group(function () {
                Route::get('/units', [OwnerUnitController::class, 'index'])->name('owner.units');
                Route::post('/units', [OwnerUnitController::class, 'store'])->name('owner.units.store');
                Route::put('/units/{unit}', [OwnerUnitController::class, 'update'])->name('owner.units.update');
                Route::delete('/units/{unit}', [OwnerUnitController::class, 'destroy'])->name('owner.units.destroy');
            });
            Route::get('/subscription', [OwnerSubscriptionController::class, 'index'])->name('owner.subscription');
            Route::post('/subscription/trial-code', [OwnerSubscriptionController::class, 'redeemTrialCode'])->middleware('throttle:5,1,trial-code:')->name('owner.subscription.trial-code');
            Route::post('/subscription/early-access', [OwnerSubscriptionController::class, 'startEarlyAccessTrial'])->middleware('throttle:5,1,trial-code:')->name('owner.subscription.early-access');

            // ── Extended Core Business Modules (Tahap 2) ──
            Route::get('/calendar', [OwnerCalendarController::class, 'index'])->name('owner.calendar');
            Route::get('/schedule-report', [OwnerAnalyticsController::class, 'legacyScheduleReport'])->middleware('module:reports')->name('owner.schedule-report');
            Route::get('/schedule-report/export', [OwnerAnalyticsController::class, 'legacyScheduleReportExport'])->middleware('module:reports')->name('owner.schedule-report.export');

            // Services & Programs
            Route::get('/services', [OwnerServiceController::class, 'index'])->name('owner.services');
            Route::get('/services/create', [OwnerServiceController::class, 'create'])->name('owner.services.create');
            Route::get('/services/{program}/edit', [OwnerServiceController::class, 'edit'])->name('owner.services.edit');
            Route::post('/services', [OwnerServiceController::class, 'store'])->name('owner.services.store');
            Route::put('/services/{program}', [OwnerServiceController::class, 'update'])->name('owner.services.update');
            Route::delete('/services/{program}', [OwnerServiceController::class, 'destroy'])->name('owner.services.destroy');
            Route::match(['post', 'patch'], '/services/{id}/toggle', [OwnerServiceController::class, 'toggleStatus'])->name('owner.services.toggle');

            // Categories
            Route::get('/categories', [OwnerCategoryController::class, 'index'])->name('owner.categories');
            Route::post('/categories', [OwnerCategoryController::class, 'store'])->name('owner.categories.store');
            Route::put('/categories/{id}', [OwnerCategoryController::class, 'update'])->name('owner.categories.update');
            Route::delete('/categories/{id}', [OwnerCategoryController::class, 'destroy'])->name('owner.categories.destroy');
            Route::match(['post', 'patch'], '/categories/{id}/toggle', [OwnerCategoryController::class, 'toggleStatus'])->name('owner.categories.toggle');

            // Additional Items
            // ADR-0023: the former add-on page lives in Layanan → Add-on (owner-portal.md §8.6).
            // BQ-181 part 5: Layanan → Staf; every plan has staff, EntitlementRules sets how many
            Route::post('/services/staff', [OwnerStaffController::class, 'store'])->name('owner.services.staff.store');
            Route::put('/services/staff/{staff}', [OwnerStaffController::class, 'update'])->name('owner.services.staff.update');
            Route::patch('/services/staff/{staff}/first', [OwnerStaffController::class, 'first'])->name('owner.services.staff.first');
            Route::delete('/services/staff/{staff}', [OwnerStaffController::class, 'destroy'])->name('owner.services.staff.destroy');
            Route::permanentRedirect('/additional-items', '/owner/services?tab=add-ons')->name('owner.additional-items');
            Route::post('/services/add-ons', [OwnerAdditionalItemController::class, 'store'])->middleware(['module:add-ons', 'subscription:add-ons'])->name('owner.services.add-ons.store');
            Route::put('/services/add-ons/{id}', [OwnerAdditionalItemController::class, 'update'])->middleware(['module:add-ons', 'subscription:add-ons'])->name('owner.services.add-ons.update');
            Route::delete('/services/add-ons/{id}', [OwnerAdditionalItemController::class, 'destroy'])->middleware(['module:add-ons', 'subscription:add-ons'])->name('owner.services.add-ons.destroy');
            Route::match(['post', 'patch'], '/services/add-ons/{id}/toggle', [OwnerAdditionalItemController::class, 'toggleStatus'])->middleware(['module:add-ons', 'subscription:add-ons'])->name('owner.services.add-ons.toggle');

            // Vouchers
            Route::get('/promos', [OwnerVoucherController::class, 'index'])->middleware(['module:promos', 'subscription:promos'])->name('owner.promos');
            Route::get('/promos/create', [OwnerVoucherController::class, 'create'])->middleware(['module:promos', 'subscription:promos'])->name('owner.promos.create');
            Route::get('/promos/{id}/edit', [OwnerVoucherController::class, 'edit'])->middleware(['module:promos', 'subscription:promos'])->name('owner.promos.edit');
            Route::get('/vouchers', [OwnerVoucherController::class, 'legacyIndex'])->middleware(['module:promos', 'subscription:promos'])->name('owner.vouchers');
            Route::post('/promos', [OwnerVoucherController::class, 'store'])->middleware(['module:promos', 'subscription:promos'])->name('owner.promos.store');
            Route::put('/promos/{id}', [OwnerVoucherController::class, 'update'])->middleware(['module:promos', 'subscription:promos'])->name('owner.promos.update');
            Route::delete('/promos/{id}', [OwnerVoucherController::class, 'destroy'])->middleware(['module:promos', 'subscription:promos'])->name('owner.promos.destroy');
            Route::match(['post', 'patch'], '/promos/{id}/toggle', [OwnerVoucherController::class, 'toggleStatus'])->middleware(['module:promos', 'subscription:promos'])->name('owner.promos.toggle');

            // Reviews
            Route::get('/reviews', [OwnerReviewController::class, 'index'])->middleware('subscription:reviews')->name('owner.reviews');
            Route::post('/reviews/{id}/reply', [OwnerReviewController::class, 'reply'])->middleware('subscription:reviews')->name('owner.reviews.reply');
            Route::match(['post', 'patch'], '/reviews/{id}/toggle', [OwnerReviewController::class, 'toggleVisibility'])->middleware('subscription:reviews')->name('owner.reviews.toggle');

            // Customers CRM
            Route::get('/customers', [OwnerCustomerController::class, 'index'])->middleware('subscription:customers')->name('owner.customers');
            Route::get('/customers/detail', [OwnerCustomerController::class, 'show'])->middleware('subscription:customers')->name('owner.customers.detail');
            Route::get('/customers/panel', [OwnerCustomerController::class, 'panel'])->middleware('subscription:customers')->name('owner.customers.panel');
            Route::post('/customers/note', [OwnerCustomerController::class, 'saveNote'])->middleware('subscription:customers')->name('owner.customers.note');

            // Settings & Configurations
            Route::get('/settings/business', [OwnerSettingController::class, 'legacyBusiness'])->name('owner.settings.legacy-business');
            // BQ-142 (owner-portal.md §8.9): Halaman Booking for every plan (D-009, D-010), behind its module until released (ADR-0021).
            Route::middleware('module:booking-page')->group(function () {
                Route::get('/booking-page', [OwnerBookingPageController::class, 'index'])->name('owner.booking-page');
                Route::post('/booking-page/appearance', [OwnerBookingPageController::class, 'updateAppearance'])->name('owner.booking-page.appearance');
                Route::get('/booking-page/appearance/colors', [OwnerBookingPageController::class, 'previewColors'])->name('owner.booking-page.appearance.colors');
                Route::get('/booking-page/qr', [OwnerBookingPageController::class, 'qr'])->name('owner.booking-page.qr');
                Route::get('/booking-page/poster', [OwnerBookingPageController::class, 'poster'])->name('owner.booking-page.poster');
                Route::post('/booking-page/media', [OwnerBookingPageController::class, 'storeMedia'])->name('owner.booking-page.media.store');
                Route::delete('/booking-page/media/{asset}', [OwnerBookingPageController::class, 'destroyMedia'])->name('owner.booking-page.media.destroy');
                Route::get('/settings/appearance', [OwnerBookingPageController::class, 'legacyAppearance'])->name('owner.settings.appearance');
                Route::get('/settings/assets', [OwnerBookingPageController::class, 'legacyAssets'])->name('owner.settings.assets');
                // BQ-154: landing page and own domain are Pro (AC-HBK-03); the former builder redirects here.
                Route::middleware('subscription:landing-page')->group(function () {
                    Route::get('/booking-page/landing', [OwnerBookingPageController::class, 'editLanding'])->name('owner.booking-page.landing.editor');
                    Route::post('/booking-page/landing', [OwnerBookingPageController::class, 'saveLanding'])->name('owner.booking-page.landing');
                    Route::get('/booking-page/landing/preview', [OwnerBookingPageController::class, 'previewLanding'])->name('owner.booking-page.landing.preview');
                    Route::post('/booking-page/domain', [OwnerBookingPageController::class, 'updateDomain'])->name('owner.booking-page.domain');
                    Route::post('/booking-page/domain/check', [OwnerBookingPageController::class, 'checkDomain'])->middleware('throttle:10,1')->name('owner.booking-page.domain.check');
                });
                Route::get('/landing-page', [OwnerBookingPageController::class, 'legacyLanding'])->name('owner.landing-page');
            });
            // BQ-141 (owner-portal.md §8.12): one Pembayaran page; the former balance page redirects to its Saldo tab.
            Route::get('/payments', [OwnerBalanceController::class, 'index'])->middleware('module:balance')->name('owner.payments');
            Route::get('/settings/balance', [OwnerBalanceController::class, 'legacyBalance'])->middleware('module:balance')->name('owner.settings.balance');
            // BQ-157 (owner-portal.md §10.2): removed gateway settings (D-016) and the withdrawn staff page.
            Route::get('/settings/payments', [OwnerBalanceController::class, 'legacyPaymentSettings'])->name('owner.payments.legacy-settings');
            Route::get('/settings/payment-setting', [OwnerBalanceController::class, 'legacyPaymentSettings'])->name('owner.payments.legacy-setting');
            Route::permanentRedirect('/staff-resources', '/owner/settings?tab=tim')->name('owner.settings.staff-resources');
            Route::get('/payouts/{payout}/proof', [OwnerBalanceController::class, 'proof'])->middleware('module:balance')->name('owner.payouts.proof');
            Route::prefix('payout-accounts')->middleware('module:balance')->group(function () {
                // BQ-127, BQ-191: the strict limit counts saved changes and wrong passwords; switching the primary account has its own.
                Route::middleware(['throttle:current-password', LimitPayoutAccountChanges::class])->group(function () {
                    Route::post('/', [OwnerPayoutAccountController::class, 'store'])->name('owner.payout-accounts.store');
                    Route::put('/{account}', [OwnerPayoutAccountController::class, 'update'])->name('owner.payout-accounts.update');
                    Route::delete('/{account}', [OwnerPayoutAccountController::class, 'destroy'])->name('owner.payout-accounts.destroy');
                });
                Route::post('/{account}/default', [OwnerPayoutAccountController::class, 'makeDefault'])->middleware('throttle:20,10,payout-account-default')->name('owner.payout-accounts.default');
            });
            Route::prefix('/settings/integrations')->middleware(['module:integrations', 'subscription:integrations'])->name('owner.settings.integrations')->group(function () {
                Route::get('/', [OwnerIntegrationController::class, 'index']);
                Route::put('/tracking', [OwnerIntegrationController::class, 'saveTracking'])->name('.tracking');
                Route::post('/calendar/connect', [OwnerIntegrationController::class, 'beginCalendar'])->name('.calendar.connect');
                Route::get('/calendar/callback', [OwnerIntegrationController::class, 'connectCalendar'])
                    ->middleware('throttle:10,1,owner-calendar-callback:')->name('.calendar.callback');
                Route::post('/calendar/test', [OwnerIntegrationController::class, 'testCalendar'])->name('.calendar.test');
                Route::delete('/calendar', [OwnerIntegrationController::class, 'disconnectCalendar'])->name('.calendar.disconnect');
            });
        });
    });

// An address no owner page answers to: still 404, but with the session and the business loaded, so a signed-in member
// keeps the portal around the message (errors/owner.blade.php). A fallback route is tried after every other route.
Route::any('/owner/{path}', [OwnerShellController::class, 'notFound'])->where('path', '.*')->middleware('tenant')->fallback();

// ── Payment webhooks (tanpa auth & CSRF, dipanggil oleh provider) ──
// Throttle longgar per IP (SEC-6): provider mengirim ulang notifikasi yang dijawab 429.
Route::middleware('throttle:120,1,payment-webhook')->group(function (): void {
    Route::post('/midtrans/webhook', [MidtransWebhookController::class, 'handle'])
        ->name('midtrans.webhook');

    Route::post('/api/webhooks/singapay/transaction', [SingaPayWebhookController::class, 'handle'])
        ->name('singapay.webhook.transaction');
});

Route::get('/access', [CustomerAccessController::class, 'show'])
    ->middleware('throttle:120,1,customer-open:')->name('customer.access.show');
Route::post('/access', [CustomerAccessController::class, 'store'])
    ->middleware('throttle:15,1,customer-exchange:')->name('customer.access.store');

// Credential-free adapters; legacy token parameters never authorize access.
Route::prefix('manage')->middleware(['throttle:customer-private', 'customer.access:manage', 'tenant'])->group(function () {
    // Payment Group Management (New Primary Customer Management)
    Route::get('/payment/{order_id}', [BookingManageController::class, 'showPaymentGroup'])
        ->name('booking.manage.payment');
    Route::get('/payment/{order_id}/invoice', [BookingManageController::class, 'invoicePaymentGroup'])
        ->name('booking.manage.payment.invoice');

    // Legacy Individual Booking Management (Backward Compatibility)
    Route::get('/{booking_code}', [BookingManageController::class, 'show'])
        ->name('booking.manage');
    Route::post('/{booking_code}/cancel', [BookingManageController::class, 'cancel'])
        ->name('booking.manage.cancel');
    Route::get('/{booking_code}/refund', [BookingManageController::class, 'showRefund'])
        ->name('booking.manage.refund');
    Route::post('/{booking_code}/refund-account', [BookingManageController::class, 'saveRefundAccount'])
        ->name('booking.manage.refund-account');
    Route::get('/{booking_code}/reschedule', [BookingManageController::class, 'showReschedule'])
        ->name('booking.manage.reschedule.show');
    Route::post('/{booking_code}/reschedule', [BookingManageController::class, 'reschedule'])
        ->name('booking.manage.reschedule.store');
    Route::get('/{booking_code}/reschedule/slots', [BookingManageController::class, 'getTimeSlots'])
        ->name('booking.manage.reschedule.slots');
    Route::get('/{booking_code}/invoice', [BookingManageController::class, 'invoice'])
        ->name('booking.manage.invoice');
    Route::post('/{booking_code}/review', [BookingManageController::class, 'storeReview'])
        ->name('booking.manage.review');
});

Route::prefix('admin')
    ->middleware(['auth', 'role:admin', 'admin.two-factor'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/security', [AdminSecurityController::class, 'show'])->middleware('no-store')->name('admin.security');
        Route::post('/security/recovery-codes', [AdminSecurityController::class, 'regenerateRecoveryCodes'])->middleware('throttle:5,1,admin-two-factor:')->name('admin.security.recovery-codes');
        Route::post('/security/two-factor', [AdminTwoFactorController::class, 'start'])->middleware('throttle:5,1,admin-two-factor-password:')->name('admin.security.two-factor.start');
        Route::post('/security/two-factor/confirm', [AdminTwoFactorController::class, 'confirm'])->middleware('throttle:10,1,admin-two-factor:')->name('admin.security.two-factor.confirm');
        Route::delete('/security/two-factor', [AdminTwoFactorController::class, 'destroy'])->middleware('throttle:5,1,admin-two-factor-password:')->name('admin.security.two-factor.destroy');
        Route::get('/early-access', [AdminEarlyAccessController::class, 'index'])->name('admin.early-access');
        Route::patch('/early-access/closing', [AdminEarlyAccessController::class, 'updateClosing'])->name('admin.early-access.closing');
        Route::patch('/early-access/{signup}/invited', [AdminEarlyAccessController::class, 'markInvited'])->whereNumber('signup')->name('admin.early-access.invited');
        Route::get('/trial-codes', [AdminTrialCodeController::class, 'index'])->name('admin.trial-codes');
        Route::post('/trial-codes', [AdminTrialCodeController::class, 'store'])->name('admin.trial-codes.store');
        Route::patch('/trial-codes/{trialCode}/disable', [AdminTrialCodeController::class, 'disable'])->whereNumber('trialCode')->name('admin.trial-codes.disable');
        Route::get('/refunds', [AdminRefundController::class, 'index'])->name('admin.refunds');
        Route::post('/refunds/{refund}/transfer', [AdminRefundController::class, 'transferDetails'])->name('admin.refunds.transfer');
        Route::patch('/refunds/{refund}', [AdminRefundController::class, 'update'])->name('admin.refunds.update');
        Route::get('/payouts', [AdminPayoutController::class, 'index'])->name('admin.payouts');
        Route::post('/payouts/{payout}/approve', [AdminPayoutController::class, 'approve'])->name('admin.payouts.approve');
        Route::post('/payouts/{payout}/complete', [AdminPayoutController::class, 'complete'])->name('admin.payouts.complete');
        Route::post('/payouts/{payout}/reject', [AdminPayoutController::class, 'reject'])->name('admin.payouts.reject');
        Route::post('/payouts/{payout}/fail', [AdminPayoutController::class, 'fail'])->name('admin.payouts.fail');
    });

// Shared booking sub-routes (no root GET /) — used by both custom-domain and slug groups.
$bookingSubRoutes = function (string $namePrefix) {
    Route::post('/booking/select-program', [BookingController::class, 'selectService'])
        ->name($namePrefix.'select-program');

    Route::get('/booking/schedule', [BookingScheduleController::class, 'showScheduleSelection'])
        ->name($namePrefix.'schedule');

    Route::post('/booking/select-schedule', [BookingScheduleController::class, 'selectSchedule'])
        ->name($namePrefix.'select-schedule');

    Route::get('/booking/schedule/slots', [BookingScheduleController::class, 'getScheduleSlots'])
        ->middleware('throttle:60,1,storefront-slots:')
        ->name($namePrefix.'schedule-slots');

    Route::get('/booking/date', [BookingScheduleController::class, 'showDateSelection'])
        ->name($namePrefix.'date');

    Route::post('/booking/select-date', [BookingScheduleController::class, 'selectDate'])
        ->name($namePrefix.'select-date');

    Route::get('/booking/time', [BookingScheduleController::class, 'showTimeSelection'])
        ->name($namePrefix.'time');

    Route::post('/booking/select-time', [BookingScheduleController::class, 'selectTime'])
        ->name($namePrefix.'select-time');

    Route::get('/booking/checkout', [BookingCheckoutController::class, 'showCheckout'])
        ->name($namePrefix.'checkout');

    Route::post('/booking/checkout', [BookingCheckoutController::class, 'processCheckout'])->block(120, 120)
        ->middleware('throttle:10,1,storefront-checkout:')
        ->name($namePrefix.'process-checkout');

    Route::post('/booking/validate-voucher', [BookingCheckoutController::class, 'validateVoucher'])
        ->middleware('throttle:60,1')
        ->name($namePrefix.'validate-voucher');

    Route::get('/booking/payment/{payment:order_id}', [BookingPaymentController::class, 'showPayment'])
        ->middleware(['throttle:customer-private', 'customer.access:payment'])
        ->name($namePrefix.'payment');

    Route::post('/booking/payment/{payment:order_id}/check-status', [BookingPaymentController::class, 'checkPaymentStatus'])
        ->middleware(['throttle:customer-status', 'customer.access:payment'])
        ->name($namePrefix.'check-status');

    Route::post('/booking/payment/{payment:order_id}/callback', [BookingPaymentController::class, 'handleCallback'])
        ->middleware(['throttle:customer-status', 'customer.access:payment'])
        ->name($namePrefix.'callback');

    Route::post('/booking/payment/{payment:order_id}/cancel', [BookingPaymentController::class, 'cancelPayment'])
        ->middleware(['throttle:customer-mutation', 'customer.access:cancel-payment'])
        ->name($namePrefix.'cancel');

    Route::get('/booking/payment/{payment:order_id}/invoice', [BookingPaymentController::class, 'showInvoice'])
        ->middleware(['throttle:customer-private', 'customer.access:invoice'])
        ->name($namePrefix.'invoice');
};

// Custom domain routing:
// Only non-platform hosts match the wildcard custom domain.
// TenantMiddleware resolves the tenant from $request->getHost() and injects slug_usaha
// into route parameters, so the controller still receives $slug_usaha correctly.
Route::domain('{custom_domain}')
    ->where(['custom_domain' => CustomDomain::tenantHostPattern()])
    ->middleware(['tenant', 'no-store'])
    ->group(function () use ($bookingSubRoutes) {
        // D-035: the home is the landing page; without one it redirects to the booking page.
        Route::get('/', [LandingPageController::class, 'show'])
            ->name('customer.booking.landing');
        Route::get('/booking', [BookingController::class, 'showServiceSelection'])
            ->name('customer.booking.program');
        $bookingSubRoutes('customer.booking.');
    });

// Subdirectory (slug-based) routing:
// GET /{slug_usaha} → showServiceSelection($slug_usaha)
// All /{slug_usaha}/booking/... routes follow.
// bookqu.my.id/ is NOT included here — it stays as the welcome page (defined above at line 33).
Route::prefix('{slug_usaha}')
    ->where(['slug_usaha' => '^(?!(sitemap\.xml|early-access|kebijakan-privasi|privacy-policy|syarat-ketentuan|terms-conditions)$)[^/]+$'])
    ->middleware(['tenant', 'no-store'])
    ->group(function () use ($bookingSubRoutes) {
        Route::get('/', [BookingController::class, 'showServiceSelection'])
            ->name('customer.booking.slug.program');
        $bookingSubRoutes('customer.booking.slug.');
    });
