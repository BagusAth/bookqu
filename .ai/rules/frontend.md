---
paths:
  - resources/views/**
  - resources/js/**
  - resources/css/**
  - public/css/**
---

# Blade, Alpine and assets

## Presentation only
No queries (`App\Models\…`, `DB::`), mutations, authorization or business calculations in Blade. Pass prepared data from the controller or a view composer.

## JavaScript is not the authority
Alpine/JS may manage UI state and prepare requests, but availability, prices, payment status, authorization, tenant identity and entitlement are decided by the server.

## Safe output into JavaScript
Pass PHP values into Alpine/JS with `@js(...)` or `Js::from(...)`, never by placing `{{ }}` inside a quoted JS string (audit defects BQ-043, BQ-058).

## Reuse components
Search `resources/views/components/` before creating one; when editing a large view, extract repeated UI into components without redesigning unrelated parts.

## Owner views are built from components first
Owner pages use the `x-ui.*` primitives and `x-owner.*` blocks listed in `resources/views/components/owner/README.md`. Markup that cannot use a component (Alpine templates, class variables) uses the same `bq-*` classes. A new pattern becomes a component before a second page copies it. The look is described in `docs/product/owner-portal.md` §9.

## Owner design rules
- Colours only from the `bq-*` tokens in `resources/css/shared/base.css`; no raw Tailwind palette colours or hex values in owner views. Each colour has one meaning; the meanings are in `docs/product/owner-portal.md` §9. Solid violet fills one main action per page; a chosen item uses `bq-selected`, never a solid fill. Page tabs (`x-owner.tabs`) and view switches (`x-ui.segmented`) have their own shape; never imitate one with chips.
- Soft colours (`bq-primary-light`, `bq-data-bg`, `bq-data-soft`, `bq-success-bg`, `bq-accent-bg`, `bq-warning-bg`, `bq-danger-bg`, `bq-info-bg`, `bq-surface-2`) may fill areas, tiles and rows on owner, admin, sign-in and public pages. Each keeps the meaning of its full colour; the table and limits are in `docs/product/owner-portal.md` §9 "Soft colours".
- Sentence case, text at least 13 px (badges, tab counts and phone navigation labels may use 12 px). Amounts and times use `bq-num`.
- Lists are table rows inside one panel, not a card per row. One primary action per view; destructive actions open the shared confirm dialog.
- A panel, form in place or dialog opens with a head that says what it is about: `x-ui.panel-head` (icon or step number), the `icon` of `x-owner.inline-form`, the `icon` and `tone` of `x-owner.dialog`. Styles of one group of pages that utilities cannot say live in `resources/css/owner/pages/`.
- Never cover the page to show or fill something: details open in `x-owner.dock`, forms on their own page or in `x-owner.inline-form`. `x-owner.dialog` is only for irreversible or rare changes.
- Show the service picture (`x-ui.service-image`) wherever a service is named. A thin line (`x-ui.fill-line`) always means how full.
- Every error state offers recovery and keeps the user's input; truncated text carries its full `title`.
- No infinite animation, decorative gradient, hover lift, emoji or uppercase micro-label; motion only in answer to an action and none under `prefers-reduced-motion`.

## Owner pages follow their contract
An owner view implements its page contract in `docs/product/owner-portal.md` §8 (contents, actions, empty states, acceptance criteria) and uses the shared blocks of §9; owner UI not described there is out of scope.

## Navigation is decided on the server
The sidebar is filtered by module, plan and role (`config/owner-navigation.php`, ADR-0021, ADR-0024); views never decide visibility. `OwnerSidebarNavigationTest` guards it.

## User text
User-facing copy is Indonesian; keep status labels consistent with `BookingState::formatLabel` / `PaymentState::formatLabel`.

One way to write each thing; `tests/Guardrails/ConsistencyRulesTest.php` checks what a scan can check:
- Prices through `App\Support\Rupiah`: `Rp150.000`, no space.
- Dates `5 Jan 2026` or `Senin, 5 Januari 2026`, no leading zero and no `05/01/2026`; times `09.00`, session ranges through `BookingTimeRange::displayLabel()`. Forms, exports and API values keep ISO formats.
- Success messages say what happened and end with a full stop: `Layanan "X" disimpan.`, not `berhasil disimpan!`.
- Words: "link" (not "tautan"), "kata sandi" (not "password"), "email", "nomor HP" (or "nomor WhatsApp" where WhatsApp is used), "masuk" (not "login"). The owner reads "booking", the customer reads "reservasi".
- Corners in owner views: `rounded-bq-tiny`, `-small`, `-control`, `-panel` or `-overlay`.

## Public pages (home, demo, early access, legal)
- Colours come from the same `bq-*` tokens and their meanings; soft colours may fill whole sections. The look, the order of the sections and what moves are in `docs/technical/domains/public-site.md`.
- Each section has its own stylesheet in `resources/css/public/landing/` and script in `resources/js/public/landing/`.
- Prices, limits and fees come from `config/plans.php` through an Action, never typed into a view. Claim only what the system does.
- Motion stops under `prefers-reduced-motion`, and the page stays readable without JavaScript.

## Customer views

The look is design A "Sampul Imersif" ([spec](../../docs/technical/design/desain-a-sampul-imersif.md), BQ-165); the components and tokens are listed in `resources/views/components/customer/README.md`.

- The landing page (`customer/landing`, D-036) is the exception to this section: its own document, stylesheet (`resources/css/customer/landing.css`) and four templates. Its colours come only from the variables of `App\Support\LandingPalette`.
- Inherit the customer booking shell. Design A pages set `@section('immersive')` and draw their own `x-customer.hero` or `x-customer.step-header`; use the `x-customer.*` components and the customer Vite entry for Alpine.
- Colours only from the `sf-*` tokens: the business colour derived by `StorefrontBranding` plus fixed neutrals and status colours. No `bq-*` owner tokens, BookQu ink or marigold, raw hex values, Tailwind palette colours or `!important` in customer views.
- Show the service picture (`x-customer.service-picture`) wherever a service is mentioned. A thin line under a date always means how full it is.
- Shapes and surfaces follow the owner's settings: `button_style` sets every control and card corner (`rounded-sf-*`), `card_style` sets every surface (`sf-card`, `sf-card-raised`, `sf-card-small`). Touch size (44 px), status colours, spacing and type sizes do not change with them.
- Text on the brand colour uses `text-sf-on-primary`/`text-sf-hero-soft`, brand text on light surfaces uses `text-sf-primary-text`; `StorefrontBranding` keeps every such pair at 4.5:1 or more.
- Build phone (< 768 px), tablet (768–1023 px) and desktop (≥ 1024 px) on purpose; the primary action sits in `x-customer.bottom-bar` on phone and tablet, and content above it keeps room for it. A grid or flex item that holds a `sf-scroll-row` needs `min-w-0`.
- Apply the tenant font and sentence case (no uppercase micro-labels). Text is at least 12 px. Format amounts through `Rupiah` and session ranges through `BookingTimeRange`; use `sf-num` for times and amounts.
- Keep inputs and give the customer a next action when an error occurs. Explain empty states and avoid claims about security, taxes or actions that the system does not guarantee. Use customer terms such as “sesi”, “ubah jadwal”, “tambahan” and “nomor pesanan”.
- Name every control, keep visible focus, use `aria-pressed` for selected dates and times and one polite live region for status updates. Bottom sheets (`x-customer.sheet`) trap focus and close with Esc. Motion responds to an action, lasts 150–200 ms and stops under `prefers-reduced-motion`; no hover lift or emoji.
