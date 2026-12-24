---
id: BQ-192
title: Standardize repository naming, structure, and role-based frontend bundles
type: refactor
status: in-progress
priority: P2
phase: 7
domain: staged-modules
requirements: []
invariants: []
lane: heavy
approval: tech-lead
decision:
launch-blocker: false
depends-on: []
---

# BQ-192: Standardize repository naming, structure, and role-based frontend bundles

Approved by the Tech Lead through the developer session on 2026-12-22. Executed as staged commits directly on branch `bagus`; the PR into `integration` is opened at the end.

## Problem

After BQ-178 archived old documentation and moved `public/js` into Vite, a scan of all 1,180 tracked files found remaining boilerplate, naming drift (Indonesian/legacy names outside the DB/URI items locked by ADR-0012), mixed frontend assets across roles, and misplaced classes/views/tests:

- `tests/Unit/.gitkeep`, the unused `inspire` command, skeleton `composer.json` metadata (`laravel/laravel`, `pestphp/pest-plugin`), and a missing `integrations.md` row in `docs/technical/domains/README.md`.
- Mixed asset/view naming (`public/logo_icon.png`, `resources/js/customer/program.js`, Indonesian owner tab views, split `partials/` conventions across `owner/` and `customer/`).
- `resources/js/app.js` bundles landing/early-access CSS and JS (including AOS) into owner, admin, and auth pages; `resources/css/app.css` (1,340 lines) ships owner and customer styles to every role; `resources/js/owner/ui.js` forces three customer pages to download owner-only Alpine components.
- Public views (`welcome`, `early-access`, `privacy-policy`, `terms-conditions`, `sitemap`) sit at the root of `resources/views/`, while `owner-layout` and `admin-layout` sit in `resources/views/layouts/`.
- Test files under `tests/Unit/` (root) and `tests/Feature/Owner/` / `tests/Feature/Security/` use inconsistent language or milestone names.
- Indonesian/legacy PHP names (`GetBeranda*`, `GetLayanan*`, `OwnerProgramController`, `ProcessPaymentWebhook`) and mixed folders (`app/Actions/Owner/`, `app/Http/Requests/Owner/`, `CustomerAccess/ReviewBooking`, `Requests/Tenant/StoreMediaAssetRequest`).

## Plan

1. **Stage 1 (safe cleanup & metadata):** remove `tests/Unit/.gitkeep` and `inspire`, update `composer.json` metadata and remove `pestphp/pest-plugin`, add `integrations.md` to `docs/technical/domains/README.md`.
2. **Stage 2 (asset naming & partials):** rename `public/logo_icon.png` → `public/images/logo-icon.png` and `resources/js/customer/program.js` → `service.js`, standardize owner/customer partials to `<area>/<feature>/partials/` (keeping `components/ui/` in place), rename Indonesian owner tab views to canonical English with query-param compatibility, and remove the redundant `owner/additional-items.blade.php` wrapper.
3. **Stage 3 (role-based CSS/JS/Vite bundles):** split `resources/css/app.css`, `resources/js/app.js`, and shared UI helpers (`dialog`, `toasts`, `copyText`) into `shared`, `owner`, `customer`, `admin`, `auth`, and `public` entries so each role loads only what it needs.
4. **Stage 4 (role-based views/layouts/components):** move public views into `resources/views/public/`, move owner/admin layouts into `owner/layouts/app.blade.php` and `admin/layouts/app.blade.php`, group `components/landing`, `components/early-access` under `components/public/`, and move `components/plan-features.blade.php` to `components/shared/plan-features.blade.php`.
5. **Stage 5 (test naming & layout):** move root `tests/Unit/*` tests into `Domain/` or `Support/`, rename Indonesian and opaque milestone test files to canonical English behaviour-based names.
6. **Stage 6 (PHP class renames):** rename `GetBeranda*` → `GetDashboard*`, `GetLayanan*` → `GetServices*`, `OwnerProgramController` → `OwnerServiceController`, and `ProcessPaymentWebhook` → `ProcessMidtransWebhook`, updating all route bindings, docs, and `ArchitectureRulesTest`.
7. **Stage 7 (folder restructuring):** move `ReviewBooking` to `Actions/Review/`, `StoreMediaAssetRequest` to `Requests/Media/`, split `Actions/Owner/` and `Requests/Owner/` into their owning domain namespaces, and keep `ADR-0012` DB/URI legacy names untouched.

Out of scope (kept as-is per developer decision): `CreateReschedulableTestBooking`, `GenerateTestBookingToken`, `lang/en/passwords.php`, `BramaStudioSeeder`, `docs/technical/design/*`, `.claude/worktrees/*`, and old local branches.

## Invariants at risk

No business rules, schema columns, tenant scopes, payment states, or public route URIs change. Risk is limited to broken class/view/route/asset references, Alpine load order, and guardrail allowlists/paths. Every stage syncs `routes/*.php`, checks zero dangling references, runs route/view compilation checks, runs the full test suite, PHPStan, Pint, Vite build (when assets/views change), and verifies affected web flows without new log errors.

## Tests

- `php artisan route:list --except-vendor`
- `php artisan view:cache && php artisan view:clear && php artisan optimize:clear`
- `php artisan test --compact` (including `DocumentationIntegrityTest` and `ArchitectureRulesTest`)
- `vendor/bin/phpstan analyse --memory-limit=1G`
- `vendor/bin/pint --dirty --format agent`
- `npm run build` (stages touching CSS/JS/Vite/Blade)
- Smoke checks on affected public, customer, owner, and admin routes with log inspection.

## Docs to update

`docs/technical/domains/README.md`, `docs/technical/peta-kode.md`, `.ai/rules/*.md` (plus regenerate `.ai/rules/index.md` if globs change), `resources/views/components/owner/README.md`, and `resources/views/components/customer/README.md` where paths change.

## Evidence (fill when done)

All 7 stages committed on branch `bagus` (PR into `integration` deferred to the developer):

- Stage 1 (`3866232`): `chore(repo): remove boilerplate and open BQ-192`
- Stage 2 (`9cd2dc5`): `refactor(views): standardize asset names and partials (BQ-192)`
- Stage 3 (`71e7b80`): `refactor(frontend): split css, js, and vite entries by role (BQ-192)`
- Stage 4 (`04d9a81`): `refactor(views): organize views, layouts, and components by role (BQ-192)`
- Stage 5 (`b9e0960`): `refactor(tests): standardize test names and strip BOMs (BQ-192)`
- Stage 6 (`e3cc57c`): `refactor(php): rename Indonesian and legacy classes (BQ-192)`
- Stage 7 (`2f04229`): `refactor(app): restructure Actions and Requests by domain (BQ-192)`
- Final fix: updated `PaymentsPageTest` layout scan path (`views/layouts` → `views/admin/layouts`; `views/owner/layouts` is already covered by `views/owner`).

Verification results:

- `php artisan route:list --except-vendor`: 231 lines, no broken bindings.
- `php artisan view:cache && php artisan view:clear && php artisan optimize:clear`: passed.
- `npm run build`: passed; all 19 `@vite()` references present in `public/build/manifest.json`.
- `vendor/bin/phpstan analyse --memory-limit=1G`: `[OK] No errors` (465/465 files).
- `vendor/bin/pint --dirty --format agent`: passed.
- `php artisan test --compact`: 1,196/1,197 passed on the full run; fixed the single failure (`PaymentsPageTest`), re-ran `PaymentsPageTest` → 12 passed (169 assertions) — 1,197/1,197 passing.
- Browser smoke check on `http://127.0.0.1:8099`: `/`, `/early-access`, `/kebijakan-privasi`, `/syarat-ketentuan`, `/login`, `/register` all returned HTTP 200 with 0 console/JS errors and 0 failed asset requests; `/owner` and `/admin` (no bare index route; routes live at `/owner/dashboard` and `/admin/dashboard`) rendered the styled 404 page with 0 console/JS errors and 0 bytes added to `storage/logs/laravel.log`.
- Ready to open PR `bagus` → `integration` (and move this item to `docs/work/done.md` in that PR per `docs/operations/workflow.md` §4.7).

## Merge into `agathan` (2026-12-24)

- Structure, class names and per-role assets come from this work item; page content and look come from `agathan` (BQ-191). Files added there follow the new folders.
- Renumbered from BQ-182, which `done.md` already uses.
- `owner/booking-page.css` replaces `owner/app.css` on Halaman Booking instead of loading next to it: two Tailwind builds on one page broke the layout of that page.
- The owner, customer, public and auth pages were photographed before and after at 390 and 1440 px, the admin pages only after the merge; the remaining differences are the clock, loading pictures and the wording rules below.
- One way to write prices, dates, times and messages is in `.ai/rules/frontend.md` ("User text") and guarded by `tests/Guardrails/ConsistencyRulesTest.php`.
