# Public site (landing, pricing, legal, sitemap)

BookQu's own marketing pages, separate from tenant storefronts.

## Entry points

| Route | Code |
|---|---|
| `/` | closure → `resources/views/public/welcome.blade.php` (components in `resources/views/components/public/landing/`: navbar, hero, day, demo, payout, features, how, pricing with the temporary early-access panel (only for guests and only while `EarlyAccessWindow` is open), faq, cta, footer). Each section has its own stylesheet in `resources/css/public/landing/`. The hero shows the hours of one example day as a dial (`hero.js`, `dial.css`; a wheel on phone and tablet) and points at a free hour while nobody touches it. `day` runs that day in five moments: the scroll position picks the moment, and inside it the phone shows choose, act and result (`day.js`). The demo begins with the kind of business and then tells one booking by itself in six steps (`demo-story.js`), with a pause button, until the visitor takes over: a customer's phone (`demo-phone`) and ten of the owner's menus (`demo-owner`, with the day board in `demo-board` and `demo-cell`), both drawn after the real booking pages and portal, over one list of example bookings (`demo-days.js`). It runs in the browser with example data (`demo.js`) and stores nothing on the server; its business name stays in `sessionStorage` and fills the early access form. Pricing compares the plans with figures of `GetPublicPlanCards`; the complete lists come from `components/shared/plan-features`. The amounts of the price slider come from `Actions/Payout/GetPayoutExamples`. `scroll.js` lets a mouse wheel glide, except over a part that scrolls itself. Under `prefers-reduced-motion` nothing moves by itself, and without JavaScript everything stays readable. Team, public WhatsApp number and payout time are in `config/support.php`; an empty team or payout time is left out of the page. `account-action` is the main button: to `/early-access#daftar` while sign-ups are open, to `/register` afterwards, and to the dashboard for a signed-in owner or admin (D-039) |
| `demo` `/demo` | `resources/views/public/demo.blade.php`: the same demo component as a page of its own, to share as a link; not served on a tenant's own domain |
| `privacy-policy` `/kebijakan-privasi` (redirect from `/privacy-policy`) | closure → `privacy-policy.blade.php` |
| `terms-conditions` `/syarat-ketentuan` (redirect from `/terms-conditions`) | closure → `terms-conditions.blade.php` |
| `early-access` `/early-access` (GET), `early-access.store` (POST, `throttle:5,1`) | `EarlyAccessController` → `resources/views/public/early-access.blade.php`, form field and footer in `resources/views/components/public/early-access/`, FAQ shared with the public home, the demo as a link to `/demo`. After a sign-up the form card shows the visitor's own data and leads to `/register`; it stays, from this browser's session, until the account exists or sign-ups close, and `?baru=1` offers the form again. An email that signed up before gets the ways on (create the account or sign in), never the data of that sign-up; `StoreEarlyAccessSignupRequest` → `CreateEarlyAccessSignup` (BQ-175, FR-PUBLIC-009), which queues one `EarlyAccessSignupNotification` with the next step and nothing the visitor typed (D-039). `EarlyAccessWindow` alone decides whether sign-ups are open; the closing time is in `platform_settings`, default 31 January 2027 at 23.59 WIB (BQ-185) |
| `admin.early-access` `/admin/early-access` (GET), `admin.early-access.closing` (PATCH) | `AdminEarlyAccessController`: sign-up list and the closing time |
| `public.count` `/hitung` (POST, `throttle:30,1`) | `PublicCountController` → `Actions/PublicSite/CountPublicEvent`: adds one to today's total in `public_page_counts` for a visit to the home, demo or early access page, or a booking in the demo. `resources/js/public/landing/count.js` sends each event at most once per browser tab with a source from a fixed list (`?dari=` or the referrer), and nothing when the browser asks not to be tracked. Only totals per day are stored; the platform admin reads them on `/admin/early-access`. Evidence: `PublicSite/PublicVisitCountTest` |
| `sitemap` `/sitemap.xml` | `SitemapController` |
| `/up` | Laravel health route |

The storefront slug pattern excludes these paths (`routes/web.php`).

## Look of the public pages

Home, demo, early access and the legal pages share one look, built from the `bq-*` tokens (`resources/css/shared/base.css`). What each colour means and which soft colours exist is in `docs/product/owner-portal.md` §9 "Soft colours"; this is how the public pages use them:

- **Soft colours carry the page.** Paper, white and soft areas do the work, one idea per section: the early access area and the main plan in soft violet, taken and paid hours in soft teal, the example day in the light of its hour (cream in the morning, then sky, mint, violet, and ink at night).
- **Strong colour is rare.** Solid violet belongs to the opening, the closing and the main buttons; dark teal to the receipt in the money section. Marigold marks only "new", the first day and a badge. Coral (`bq-hand`) is only the hand that points at an hour.
- A colour may be scenery here, but where it stands for a state (taken, chosen, free) it keeps its meaning from the portal.
- Sections differ by shape and content, not by a new background each time. No gradient as decoration, and text keeps 4.5:1.
- Few words: one thought per section, and what can be shown is not explained.

## Tenant booking page look and sharing (BQ-142)

The owner sets the look of the storefront in Halaman Booking (`owner.booking-page`, owner-portal.md §8.9, D-009):

- logo and cover from the media gallery;
- theme colour, button style (pill, rounded, square), card style (elevated, outline, soft), font and description.

`App\Support\StorefrontBranding` holds the allowed values and normalises stored ones for `customer/layouts/booking-shell`, which writes them as `--sf-*` variables for every customer page (BQ-165). The cover shows the brand colour as chosen; buttons use the same hue darkened by `App\Support\BrandTone` when white or the text would not stand out. `colorStyle()` writes the variables for the storefront and for the preview in Tampilan (`owner.booking-page.appearance.colors`). Unknown values fall back to the defaults, so nothing reaches the style block unvalidated. Older values map to the new names. It also derives the text colours on the brand colour, the brand text colour and tints (every text pair at 4.5:1 or more), the corner radii per button style and the shadows per card style.

Templates (D-028): Modern, Rapi and Tegas fill button style, card style and font in Tampilan; the brand colour stays the business's. `StorefrontBranding::templateFor()` recognises the current template from the three saved values, otherwise `custom` ("Kustom"); nothing new is stored.

Sharing (FR-PUBLIC-006, D-010):

- copy, open and WhatsApp share;
- an SVG QR code of the current link (`Actions/Tenant/BuildBookingQr`, `bacon/bacon-qr-code`, approved 2026-11-10);
- a printable poster;
- ready texts for an Instagram bio and a WhatsApp message.

Every image lives in the tenant's media gallery under `tenants/{id}/assets` (FR-ASSET-005):

- `Actions/Media/StoreMediaAsset` adds images;
- `Actions/Media/DeleteMediaAsset` asks for confirmation while an image is the logo, the cover, a service image or the landing page banner, then clears those references.

Evidence: `Owner/BookingPageSettingsTest`.

## Landing page and own domain for Premium (BQ-154, D-035)

Two Halaman Booking sections for Premium and the retired Pro plan (owner-portal.md §8.9, FR-PUBLIC-007, D-005). Without the capability they show the upgrade prompt, and their routes refuse writes through `subscription:landing-page` (AC-HBK-03).

- **Landing page (D-036):** one row per business in `tenant_landing_pages` with a `draft` and a `published` design (JSON), a `revision` and `published_at`. The former columns (`template`, `headline`, `sections`, `banner_asset_id`) are unread and dropped by BQ-203. It is separate from the booking page (D-035): `Customer/LandingPageController` shows it on `/` of the connected own domain while it is published and the plan includes it, and otherwise redirects (302) to `/booking`. The BookQu address never shows it.
  - **Design:** `App\Domain\Landing\LandingDesign` holds the templates, sections, layouts, tones, fonts and text limits. `normalize()` runs on every save and every read, so an unknown value never reaches the page.
  - **Writing:** `Actions/Tenant/SaveLandingPage` (`save`, `publish`, `unpublish`, `discard`, `reset`) locks the row, drops ids of other businesses or removed records, and refuses an older `revision` (`LandingDraftOutdated`, HTTP 409). Deleting a gallery image clears it from both designs and raises the revision.
  - **Reading:** `GetLandingPage` prepares the view data from the design and the live records (services, reviews, bookable staff, opening hours through `GetLandingHours`, voucher, gallery) and lists the sections left out for lack of data. Default texts come from `LandingCopy`, drawings from `LandingArtwork` (`resources/art/landing`), colours from `LandingPalette`, which keeps every text pair at 4.5:1.
  - **Picking a service** posts to `customer.booking.select-program`, the same route as the booking page, only while `Actions/Booking/AcceptsOnlineBookings` allows it.
  - **Views:** `customer/landing` with one partial per section and `resources/css/customer/landing.css`. The editor (`owner/landing-editor`, `resources/js/owner/landing-editor.js`) shows the same view through `owner.booking-page.landing.preview`; its response is never cached.
- **Sharing and search:** `x-customer.share-meta` writes the description, canonical address and Open Graph tags of the landing page and the booking page; `App\Support\ShareImage` picks the picture (JPG, because WhatsApp reads no SVG). The BookQu sitemap lists the pages of `Actions/Tenant/ListPublicPages`: a connected own domain replaces the BookQu address. This is allowed across hosts because every own domain serves the same `robots.txt`, which names that sitemap. `/sitemap.xml` itself answers 404 on an own domain.
- **Images:** `StoreMediaAsset` makes a large photo smaller with `App\Support\ImageShrinker` (GD). Without GD, or when the photo would not fit in memory, the original is kept.
- **Own domain:** stored normalised (`App\Domain\Tenant\CustomDomain`: lower case, no scheme, path or trailing dot, never a platform domain) and unique across businesses (AC-HBK-04). Saving sets `custom_domain_status = pending` and queues `CheckCustomDomainJob`. `Actions/Tenant/CheckCustomDomain` asks DNS through `App\Infrastructure\Dns\DnsLookup`: connected only when (1) the CNAME is `CUSTOM_DOMAIN_CNAME_TARGET` or an A record is in `CUSTOM_DOMAIN_A_RECORDS` (`config/custom-domains.php`, set per environment), (2) the TXT record at `_bookqu.<domain>` is `bookqu-verify=<custom_domain_token>`, which proves the business owns the domain (a new domain gets a new token), and (3) the plan still includes own domains; a business below Premium keeps its domain saved but it stops resolving. "Cek sekarang" runs it at once and shows the records found; `domains:check` re-checks every domain hourly.

Evidence: `Owner/LandingPageAndDomainTest`, `Customer/LandingPageContentTest`, `Customer/OwnDomainLandingPageTest`, `Unit/Domain/LandingDesignTest`, `Unit/Support/LandingPaletteTest`, `Unit/Support/ImageShrinkerTest`, `Unit/Support/ServiceArtworkTest`, `Customer/CustomDomainBookingTest`.

## Customer pages design (BQ-165)

Every customer page — storefront, schedule, checkout, waiting for payment, success and invoice, payment status, manage, reschedule, access link and errors — uses design A "Sampul Imersif" ([spec](../design/desain-a-sampul-imersif.md)) and follows the owner's appearance: colour, font, button style and card style. Phone, tablet and desktop have their own layouts. Views only display server data; availability, prices, payment status and access stay with the existing Actions. The service list is server-rendered and services can be chosen without JavaScript; the customer Vite bundle and the page scripts add search, filters, the calendar and the time picker. The checkout refreshes the server quote after changes. Saved contact details are scoped to the business on the device. BQ-164 brought the pages onto one shell first; BQ-165 replaced its look.

Evidence: `Unit/Support/StorefrontBrandingTest`, `Components/CustomerComponentsTest`, `Owner/BookingPageSettingsTest`, `Customer/CustomerFrontendSpecificationTest`, `Customer/ThreeStepBookingFlowTest`, `Customer/BookingManageTest`.

## Customer navigation and error view data (BQ-166)

- The storefront payment success view shows a "Kelola" link to `manageUrl`, which it receives only when the browser session has a live [Management grant](../adr/ADR-0006-management-link-module.md) covering the payment and its exact booking group. Checkout-only access and cancelled bookings receive a null value.
- Single-booking and payment-group management views receive `continuePaymentUrl` while the grant covers that payment, the bookings are pending and the stored payment deadline has not passed. The view shows it as the primary "Lanjutkan pembayaran" action. The destination is the existing payment page. Both destinations use the canonical platform origin and carry no credentials.
- Customer error views receive `branding`, `businessName` and `storefrontUrl` for a storefront tenant established by the tenant middleware. A connected custom domain also needs the plan to include it. Errors without eligible storefront context and private access refusals use BookQu branding. Existing storefront CSRF recovery continues to redirect back to the form.

Evidence: `Customer/CustomerAccessTest`, `Customer/StorefrontErrorBrandingTest`.

## Evidence

`tests/Feature/PublicSite/LandingPagePricingTest.php`, `PrivacyPolicyTest.php`, `TermsConditionsTest.php`, `SitemapTest.php` (same folder), `EarlyAccess/EarlyAccessSignupTest.php`.

## Status

Functional: Implemented · Verification: Verified · Architecture: Target

Landing pricing is prepared by `GetPublicPlanCards`; the Blade contains no model queries or tenant selection from session input. Prices match the plans table used at checkout, and feature labels share the owner comparison with unreleased capabilities omitted. Planned features appear only with the label "Segera hadir". Ambiguous memberships fail closed rather than choosing a session tenant.
