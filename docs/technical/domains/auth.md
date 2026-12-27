# Authentication & accounts

Owns owner registration, login, email verification, password reset, roles and account settings.

## Entry points

| Route | Controller |
|---|---|
| `login`, `login.store`, `logout` | `Auth/AuthenticatedSessionController` |
| `register`, `register.store` | `Auth/RegisteredUserController` → `Actions/Auth/RegisterOwner`: creates `User` (role `owner`), `Tenant`, and the starting plan (`StartAccountPlan`, FR-SUB-015) in one transaction (BQ-112); login and the verification mail follow the commit |
| `auth.google.redirect`, `auth.google.callback`, `auth.google.complete(.store)` | `Auth/GoogleAuthController` → `Actions/Auth/ResolveGoogleSignIn`, `RegisterOwnerWithGoogle` (BQ-172) |
| `owner.settings.account.password-link` | `Owner/OwnerPasswordSetupController`: mails the FR-AUTH-007 link to the signed-in member, who stays signed in |
| `owner.settings.account.google-confirm`, `.password`, `.google` | `Owner/OwnerSignInMethodController` → `Actions/Auth/SetFirstPassword`, `DisconnectGoogle` (BQ-205) |
| `account.email.confirm`, `owner.settings.account.pending-email` | `Auth/AccountEmailController` → `Actions/Account/ConfirmEmailChange` (BQ-206) |
| `verification.notice/verify/send` | `Auth/EmailVerificationController` (`signed`, `throttle:6,1`) |
| `password.request/email/reset/store/update` | `Auth/PasswordResetLinkController`, `Auth/NewPasswordController` |
| `owner.settings.account`, `owner.settings.account.delete` | `Owner/OwnerSettingController` → `Actions/Account/UpdateOwnerAccount`, `DeleteOwnerAccount` |
| `admin.two-factor.challenge(.store)` | `Auth/AdminTwoFactorChallengeController` → `Actions/Auth/VerifyAdminTwoFactor` (BQ-177) |
| `admin.security.two-factor.start/confirm/destroy` | `Admin/AdminTwoFactorController` → `Actions/Auth/PrepareAdminTwoFactorSetup`, `ConfirmAdminTwoFactor`, `DisableAdminTwoFactor` (BQ-193) |
| `admin.security`, `admin.security.recovery-codes` | `Admin/AdminSecurityController` → `Actions/Auth/RegenerateAdminRecoveryCodes` (BQ-177) |

Middleware: `auth`, `verified`, `role:owner` / `role:admin` (`RoleMiddleware`), `admin.two-factor` (`EnsureAdminTwoFactor`) on the admin group. `User` implements `MustVerifyEmail`; password cast `hashed`.

## Requirements

FR-AUTH-001…006; FR-AUTH-007 (password reset) and FR-AUTH-008 (rate limiting) are `Proposed`; FR-AUTH-009 (Google sign-in, BQ-172); FR-AUTH-010 (admin two-step verification, BQ-177).

## Evidence

`tests/Feature/Auth/AuthTest.php`, `Auth/PasswordResetTest.php`, `Owner/SettingsTest.php`, `Owner/AccountChangeRequiresCurrentPasswordTest.php`, `Auth/AtomicOwnerRegistrationTest.php`, `Auth/GoogleSignInTest.php`, `Auth/AdminTwoFactorTest.php`, `Unit/Domain/TotpTest.php`, `Auth/SignInMethodsTest.php`, `Auth/AccountSecurityTest.php`, `Team/GoogleInvitationTest.php`, `Auth/EarlyAccessRegistrationTest.php`.

Early access sign-up to registration (FR-PUBLIC-009, FR-SUB-015): a valid `/early-access` sign-up stays in the visitor's session (`EarlyAccessController::PREFILL_KEY`) and fills `register`; on the Google completion form it fills only the business fields. Both forms look up early access only for that session's own email, never for an email typed or passed in the URL. Creating an account forgets the key, and signing out invalidates the whole session.

BQ-205 (FR-AUTH-009, D-038): Google's redirect and callback are open to signed-in users, because Google accepts one registered address. The callback of a signed-in user never signs in or links: it answers only an open request in the session (`GoogleConfirmation`, one user, 10 minutes, used once) and requires the same `google_id`. `SetFirstPassword` locks the user, refuses an account that has a password, rotates the remember token and ends the other sessions. `password.reset` and `password.store` also work while signed in; a reset signs out everywhere. `TenantPermission` maps every `settings.account.*` route except the deletion to `account.manage`, so each role manages its own sign-in. The payout account page shows the way to a password instead of forms that need one.

BQ-206 (FR-AUTH-004, FR-AUTH-008, D-038): `users.pending_email` holds a requested address; `email` changes only in `ConfirmEmailChange`, which rechecks uniqueness, deletes password tokens of the former address and ends the other sessions. `AccountMailLinks` signs mailed links on `APP_URL`. `verification.verify` marks the email only for its own signed-in user. `SignInAttempts` counts 10 password attempts per email in 10 minutes, before the password is checked, behind the route throttle. `AccountSecurityNotification` goes to the address, not to the user, so team notification rules do not filter it. A Google account without a BookQu account whose email has an open invitation goes to the invitation page (`PendingGoogleRegistration`); `ManageTeam::accept` then takes the Google id instead of a password.

BQ-193 (FR-AUTH-010, D-031 amended): two-step verification is optional. An admin without a confirmed authenticator signs in like any account. On `admin.security` the admin repeats the password, which stores a new unconfirmed secret and opens a 10-minute setup in the session; a correct code confirms it and marks only that session as passed, so the admin's other sessions go to the challenge. Turning it off needs the password and a code or recovery code.

BQ-177 (FR-AUTH-010, D-031), while two-step verification is on: a correct admin password signs nobody in. `AuthenticatedSessionController::store` checks it with `Auth::validate` and `AdminTwoFactorSession::begin` keeps only the user id and the remember choice in the session for 5 minutes, then sends the admin to the challenge. `App\Domain\Auth\Totp` implements RFC 6238 (SHA-1, 30 s, 6 digits, ±1 step) without a package; the QR code uses `bacon/bacon-qr-code`. `VerifyAdminTwoFactor` locks the user row, accepts each time step once (`users.two_factor_last_step`) and each recovery code once (`RecoveryCodes`, SHA-256 hashes), and allows 5 wrong codes per admin per minute besides the route throttle; an unconfirmed secret passes only the setup confirmation. Secret and recovery hashes use encrypted casts and are hidden from serialization. A passed session stores `admin_two_factor.passed_user_id`; `EnsureAdminTwoFactor` signs out any admin session without it (remember-me cookie, sessions from before it was turned on) and starts the challenge. `admin:two-factor-reset {email}` (Tech Lead, server) clears the factor, rotates the remember token and deletes the admin's sessions. `AdminTwoFactorChangedNotification` mails enable, disable, reset and new recovery codes.

BQ-112: every owner page includes `components/owner/session-expired`, which wraps `window.fetch`; a same-origin response with status 419 or 401 opens the "Sesi Anda telah berakhir" dialog (reload or sign in again) instead of leaving only a generic failure toast.

BQ-098: changing the email or setting a new password requires `current_password` (`UpdateOwnerAccountRequest`); name and phone stay free. A new email waits for confirmation (BQ-206); `AccountEmailChangedNotification` (masked new address) goes to the present one. A new password rotates the remember token and deletes the user's other rows in the `sessions` table (database session driver), then regenerates the current session. A password reset (FR-AUTH-007) rotates the remember token and deletes every stored session of the account; both use `Actions/Auth/EndUserSessions`. Account deletion requires `delete_password` (`DeleteOwnerAccountRequest`) besides the typed confirmation. `DeleteOwnerAccount` also refuses while a `pending` or `paid` booking is dated today or later, or an online booking payment is pending or failed less than 24 hours ago, because a late success would credit a deleted business (BQ-197). The forgot-password form gives one answer for every address (FR-AUTH-007).

## Status

Functional: Implemented · Verification: Verified (partial) · Architecture: Needs Refactor

## Known gaps

| Gap | Item |
|---|---|
| None open | — |

BQ-131: platform owner role is distinct from the tenant role. TenantPermission owns the Pemilik/Manajer/Kasir map; permission middleware and policies enforce it server-side. Own account fields refer to the signed-in member, not the business owner. Cashier dashboard/customer responses omit revenue/spending, and notification delivery/feed/counts are role-filtered. Existing admin/customer authorization mechanisms are unchanged.

BQ-146: a team invitation expires after 24 hours. A user sends at most ten invitations per hour. The emailed fragment is exchanged via a rate-limited, CSRF-protected POST for a session-bound invitation reference. Storage contains only the selector and secret hash. Delivery uses an encrypted queue job and a non-logging mailer. Acceptance rechecks expiry, invited email, membership and seats before consuming the invitation. New invitees create an account without opening a business or starting a trial.

BQ-173: the password reset and email verification links are built from `APP_URL` (`AppServiceProvider::buildMailedAuthLinksFromAppUrl`, the verification link signed on that origin), never from the request's Host header, so a forged Host cannot mail a reset token to another host. Evidence: `Auth/EmailLinkHostTest`.

BQ-172 (FR-AUTH-009, D-029): Google sign-in through Laravel Socialite, scopes `openid profile email`, no Google token stored. `ResolveGoogleSignIn` signs in by `users.google_id`, otherwise links the account with the same email once, only when Google reports `email_verified`; admin accounts and an email already linked to another Google id are rejected with one generic message. Linking an account whose email was never verified removes its password, rotates the remember token and deletes its sessions, because its creator never proved the email (pre-account takeover). A sign-in marks the account email verified only when it equals the Google email, ignoring letter case; after an email change the new address is verified through its own link. An unknown Google account is kept in the session for 30 minutes (`google_registration`) while the owner completes the registration form without email and password (`CompleteGoogleRegistrationRequest`); `RegisterOwner` then creates user, tenant and trial in one transaction with `password = null` and the email verified, and no verification mail is sent. Password and Google sign-in share `Controllers/Concerns/FinishesSignIn`. `User::hasPassword()` is false for such an account: password sign-in fails, every `current_password` check fails, the account settings hide the password and deletion forms and make the email read-only, and the owner requests the FR-AUTH-007 reset link, which signs them out. Evidence: `Auth/GoogleSignInTest`.

BQ-170: the account update, account deletion and payout account mutations share a current-password budget of five requests per minute per signed-in user. Payout account mutations have a stricter limit behind it (`LimitPayoutAccountChanges`, BQ-191). Validation never flashes the deletion password back into the session. The Google Calendar OAuth callback has a separate throttle, and a role gate with no configured roles denies access.
A revoked or otherwise invalid existing membership invalidates the session on the next owner request.
