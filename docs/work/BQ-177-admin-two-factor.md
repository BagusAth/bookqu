---
id: BQ-177
title: Require two-factor authentication for platform admins
type: improvement
status: in-progress
priority: P1
phase: 5
domain: auth
requirements: [FR-AUTH-010, FR-AUTH-005, FR-AUTH-008, NFR-SEC-006]
invariants: []
lane: heavy
approval: tech-lead
decision: D-031
launch-blocker: false
depends-on: []
---

# BQ-177: Require two-factor authentication for platform admins

## Problem

A platform admin signs in with email and password only, through the same form as owners (`AuthenticatedSessionController::store` → `FinishesSignIn`). The admin area (`routes/web.php`, prefix `admin`, `auth` + `role:admin`) shows every tenant's figures and early access sign-ups, reveals refund transfer details and approves, completes, rejects and fails owner payouts. One leaked or reused password gives that access. Google sign-in already refuses admins (FR-AUTH-009), so the password is the only factor. Finding SEC-3 of the main-branch audit of 7 Dec 2026.

No requirement covered a second factor, so the Product Lead decided the user-facing part (D-031) and the Tech Lead the design below before coding. Both approved on 7 Dec 2026, confirmed through the developer; the Tech Lead did not choose between the TOTP options, so option A (no new dependency) was built and can still be swapped in review.

## Plan

1. **Method:** time-based one-time codes (TOTP, RFC 6238: 6 digits, 30 seconds, SHA-1) from an authenticator app (Google Authenticator, Microsoft Authenticator, Authy). The QR code uses the existing `bacon/bacon-qr-code`.
   - Option A (proposed): a small `App\Domain\Auth\Totp` class (base32 secret, `hash_hmac`, ±1 time step, `hash_equals`). No new dependency.
   - Option B: `pragmarx/google2fa` (new dependency, Tech Lead approval).
2. **Schema** (`users`): `two_factor_secret` (encrypted cast), `two_factor_recovery_codes` (encrypted cast, hashed codes), `two_factor_confirmed_at`, `two_factor_last_step` (a code is accepted once, against replay inside its 30-second window). Hidden from serialization.
3. **Sign-in:** when the password is right and the user is an admin, the user is not signed in yet. The session keeps only the pending user id and the remember choice for 5 minutes, and the browser goes to `/two-factor-challenge`. A correct code (or a recovery code) signs in, regenerates the session and records `two_factor_passed_at` in it. The challenge is rate-limited per pending user and per IP, and the error never says whether the password or the code was wrong.
4. **Enrolment:** an admin without a confirmed second factor is sent, after the password, to an enrolment page (QR code, secret as text, confirm with one code). Only then are 8 single-use recovery codes shown, once.
5. **Enforcement on every request:** middleware `EnsureAdminTwoFactor` on the admin group requires `two_factor_passed_at` in the session. This also covers a session restored from the remember-me cookie and admin sessions that exist at deploy time: they pass the challenge once.
6. **Lost device:** the admin signs in with a recovery code and enrols again. Without recovery codes, the Tech Lead runs `php artisan admin:two-factor-reset {email}` on the server; the command refuses non-admin accounts and is logged without secrets.
7. **Notices:** the admin receives an email when the second factor is enabled, reset or recovery codes are regenerated.
8. **Scope:** admins only. Owners and team members are unchanged; an optional second factor for owners is a separate decision.

## Invariants at risk

None of the booking, payment or tenancy invariants. Auth risks and their guard:
- Admin reaches `/admin` without a code (remember-me cookie, old session, direct URL) → middleware on the admin group, tests for each path.
- Code replay or guessing → one use per time step, rate limit, `hash_equals`.
- Secret leak through logs or JSON → encrypted cast, `$hidden`, nothing logged.
- Owner sign-in changes by accident → owner login tests stay unchanged and green.

## Tests

`tests/Feature/Auth/AdminTwoFactorTest.php`:
- admin with correct password is not signed in until the code; wrong code rejected with a generic message; rate limit on the challenge
- correct code signs in and reaches `/admin/dashboard`; the same code cannot be used twice
- recovery code works once
- admin without enrolment is sent to enrolment and cannot open `/admin/*` until confirmed
- admin session restored from the remember-me cookie must pass the challenge
- pending challenge expires after 5 minutes
- owner and team member sign-in unchanged (no challenge)
- `admin:two-factor-reset` resets an admin and refuses an owner
- secret and recovery codes are encrypted in the database and absent from `toArray()`

Unit test for `Totp` against the RFC 6238 test vectors (option A).

Manual: enrol with a real authenticator app on the sandbox.

## Docs to update

- `docs/requirements.md`: new FR-AUTH-010 (after D-031 is approved)
- `docs/domains/auth.md`: how admin sign-in works, evidence
- `docs/operations.md`: `admin:two-factor-reset`, and enrolling the production admin right after deploy

## Evidence (fill when done)

- Built: option A (`App\Domain\Auth\Totp`, `RecoveryCodes`), `AdminTwoFactorSession`, `EnsureAdminTwoFactor`, challenge/setup controllers, admin "Keamanan" page, `admin:two-factor-reset`, `AdminTwoFactorChangedNotification`, migration `add_two_factor_columns_to_users_table`.
- Existing admin-route tests sign in through `TestCase::actingAsAdmin()`, a session that already passed the second factor; the tests of the factor itself use `actingAs` and go through the challenge.
- `php artisan test --compact tests/Feature/Auth/AdminTwoFactorTest.php tests/Unit/Domain/TotpTest.php`: 19 passed (RFC 6238 vectors included).
- Recovery codes shown after setup or regeneration travel once through the flashed session; with `SESSION_ENCRYPT=false` they sit in the `sessions` table until the next request (audit SEC-8 proposes session encryption).
- Manual: not yet enrolled with a real authenticator app.
