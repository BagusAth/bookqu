---
id: BQ-176
title: Send baseline HTTP security headers on every response
type: improvement
status: in-progress
priority: P1
phase: 5
domain: tenancy
requirements: [NFR-SEC-001, NFR-SEC-004]
invariants: []
lane: heavy
approval: tech-lead
decision:
launch-blocker: false
depends-on: []
---

# BQ-176: Send baseline HTTP security headers on every response

## Problem

The application sends no browser security headers except on private customer-access responses (`CustomerAccessHeaders`). Owner and admin pages can be framed by another site (clickjacking), responses carry no `nosniff`, and HTTPS is not pinned with HSTS. `docs/operations/operations.md` does not say the server adds them either. Finding SEC-2 of the main-branch audit of 7 Dec 2026.

## Plan

1. `App\Http\Middleware\SecurityHeaders`, appended to the global middleware stack in `bootstrap/app.php`, so web, owner API, webhook and error responses all get it:
   - `X-Content-Type-Options: nosniff`
   - `X-Frame-Options: SAMEORIGIN` and `Content-Security-Policy: frame-ancestors 'self'`
   - `Referrer-Policy: strict-origin-when-cross-origin`
   - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
   - `Strict-Transport-Security: max-age=31536000` only for HTTPS requests in production, without `includeSubDomains` (custom booking domains and other subdomains are not pinned).
2. A header a route already set wins: customer-access pages keep `Referrer-Policy: no-referrer`.
3. No full content policy yet: the pages load Midtrans Snap, Google Analytics and Meta Pixel, so a script/style CSP needs its own inventory and a report-only phase.

## Invariants at risk

None. Headers only; no booking, payment or tenancy logic changes. Nothing in the application embeds its own pages in an iframe; Midtrans Snap frames its own domain inside our page, which `frame-ancestors` does not restrict.

## Tests

- `tests/Feature/Security/SecurityHeadersTest.php`: headers on a public page and on a webhook error response; customer access keeps `no-referrer`; HSTS over HTTPS in production without subdomains; no HSTS over plain HTTP.
- Manual after deploy: `curl -sI https://bookqu.my.id/` shows the headers; owner payment page with Midtrans Snap and the SingaPay redirect still work.

## Docs to update

- `docs/operations/operations.md` §8 checklist: verify the headers in production.

## Evidence (fill when done)

- `php artisan test --compact tests/Feature/Security/SecurityHeadersTest.php`: 5 passed; 4 of them fail with the middleware removed.
- `php artisan test --compact`: 1150 passed, 1 failed (`Database/DatabaseSeederTest`, intermittent before this change, random demo data).
- `vendor/bin/phpstan analyse --memory-limit=1G`: no errors.
