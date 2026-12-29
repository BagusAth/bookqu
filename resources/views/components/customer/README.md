# Customer components

Customer pages follow design A "Sampul Imersif" ([spec](../../../../docs/technical/design/desain-a-sampul-imersif.md), BQ-165). The booking shell writes the business's appearance as `--sf-*` variables on `.customer-shell`; components read them through the `sf-*` classes and utilities in `resources/css/customer/storefront.css`. Views pass display data prepared by the server; components never decide availability, prices or access.

## Tokens

| Group | Utilities / classes | Source |
|---|---|---|
| Brand colours | `bg-sf-primary`, `text-sf-on-primary`, `text-sf-primary-text`, `bg-sf-tint`, `bg-sf-tint-strong`, `bg-sf-hero-faint`, `text-sf-hero-soft` | `StorefrontBranding::for()` from `theme_color` (§2.1) |
| Neutrals and status | `bg-sf-page`, `bg-sf-surface`, `text-sf-text`, `text-sf-muted`, `border-sf-line`, `border-sf-divider`, `bg-sf-*-bg` / `text-sf-*` for success, warning, danger, info | fixed (§2.2, §2.3) |
| Shape | `rounded-sf-control`, `-tile`, `-area`, `-chip`, `-card`, `-card-small` | `button_style` (§3.1) |
| Surface | `shadow-sf-card`, `shadow-sf-raised` | `card_style` (§3.2) |
| Font | `font-sf` (set on the shell) | `font_family` |

Classes: `sf-btn` (primary), `sf-btn-secondary`, `sf-btn-on-primary` (on the hero), sizes `sf-btn-lg` / `sf-btn-sm` / `sf-btn-icon`; `sf-chip` + `sf-chip-count`; `sf-nav-item`; `sf-field`, `sf-area`, `sf-field-group`, `sf-field-error`; `sf-tile` + `sf-tile-note` with `sf-time` (times) or `sf-date` / `sf-day` (dates); `sf-card`, `sf-card-raised`, `sf-card-small`; `sf-note[data-tone]`; `sf-scroll-row`, `sf-fade-end`; `sf-has-bottom-bar` on the content above a bottom bar; `sf-num` for amounts and times. A grid or flex item that holds a `sf-scroll-row` (date strip, chips, favourites carousel) needs `min-w-0`, or the row widens the page. Never write hex values, Tailwind palette colours or `!important` in customer views.

## Components

| Component | Props | Notes |
|---|---|---|
| `x-customer.hero` | `name`, `title` (default "Reservasi di {name}"), `description`, `logo`, `initials`, `banner`, `address`, `mapsUrl`, `waUrl`, `homeUrl`, `overlap`, `pattern` | Storefront hero. Phone `h1` is the name; tablet/desktop show `title`. `overlap` leaves room for the search bar that sits half over it. A banner replaces the brand colour under a scrim |
| `x-customer.hero-ornament` | `pattern` (a key of `HeaderPattern::PATTERNS`, default `rings`), `rings` (classes for size and position of the rings) | The line pattern of a header; hidden with a banner. Pages pass `$branding['pattern']` |
| `x-customer.step-header` | `title`, `step` (1–3) or `business`, `backUrl`, `backLabel`, `service`, `serviceMeta`, `serviceImage`, `changeUrl`, `logo`, `initials`, `homeUrl`, `waUrl`, `meta`, `width`, `pattern`; slot `actions` | Header of every page after the storefront (`sf-head`): mid brand tint with a hard edge. Put `sf-lift` on the content wrapper so its first cards lie half on the header |
| `x-customer.bottom-bar` | `label`, `total`, `always`, `wrap`, `ariaLabel`; slots default (action), `summary`, `note` | Phone and tablet; hidden from 1024 px unless `always` |
| `x-customer.service-card` | `href`, `name`, `price`, `duration`, `category`, `description`, `image`, `favorite`, `showOpenDay`, `openDay` | Picture card: favourites carousel on phone, card grid from tablet. `openDay` (`GetNextOpenDays`) is the first day with a free session |
| `x-customer.service-row` | `href`, `name`, `price`, `duration`, `image`, `showOpenDay`, `openDay` | List row with picture, phone only |
| `x-customer.service-picture` | `src`, `name` | The owner's photo, or the illustration that fits the service name. Use it wherever a service is mentioned |
| `x-customer.next-open` | `day` | "Hari ini 14.00" or "Belum ada jadwal kosong" |
| `x-customer.category-chips` | `categories` (`key`, `label`, `short`, `count`), `active`, `model` (Alpine property), `variant` (`chips` / `nav`), `label` | Chips scroll on phone and wrap from tablet; `nav` is the desktop side list |
| `x-customer.date-strip` | `dates` (`date`, `label`, `is_available`, `filled_percent`), `currentDate`, `label`, `heading`, `calendarSheet` | Snap strip; the thin line (`sf-fill`) under a date shows how full it is; Alpine `selectedDate` / `selectDate()` |
| `x-customer.month-calendar` | `headingId`, `select` | The page gives it a card. Alpine contract in the file header (`calendarDays`, `monthLabel`, …) |
| `x-customer.time-grid` | `items` (Alpine collection), `label`, `prices` (Alpine expression: show the price on each time) | 3 columns of large times, with the note or the end time; `isSlotSelected()` / `selectSlot()` |
| `x-customer.sheet` | `id`, `title`, `description`; slot `footer` | Bottom sheet; needs `resources/js/owner/ui.js` (`ownerDialog`) on the page |
| `x-customer.summary-panel` | `title`, `eyebrow`, `rows`, `total`, `totalLabel`, `sticky`, `image`, `imageName`; slots default, `total`, `action`, `note` | Side summary from tablet up |
| `x-customer.ticket` | `ticket` (`GetCustomerTicket`), `status`, `tone`, `code`, `codeLabel`, `location`, `mapsUrl`, `struck`, `stub` (`below` / `side`); slots default, `action` | The reservation as a ticket: picture, state, date, time, place and code. `struck` greys the picture of a released session |
| `x-customer.order-line` | `service`, `image`, `lines`, `muted` | Which order this is, in one line with a picture |
| `x-customer.way` | `steps` (`label`, `at`, `state`, `icon`), `label` | The way of a reservation or refund; `state` is `done`, `due`, `next` or `ended` |
| `x-customer.row` | `icon`, `title`, `detail`, `href`, `open`, `external` | A line of a list card: opens a link, or its slot |
| `x-customer.quick` | `icon`, `label`, `name`, `href`, `external` | Round shortcut such as Kalender or Bagikan |
| `x-customer.copy` | `value`, `name` | "Salin" next to a code |
| `x-customer.field` | `name`, `label`, `id`, `type`, `value`, `error`, `live`, `multiline`, `rows` | Input with its name inside the frame. `data-needed` holds our own words for a missing value (`app.js`) |
| `x-customer.book-again` | `tenant`, `serviceId`, `label` | Starts a new reservation of the same service |
| `x-customer.dead-link` | – | A management link that no longer works |
| `x-customer.status-note` | `tone` (`info`, `success`, `warning`, `danger`, `brand`), `title`, `icon` | Status colours never follow the brand |
| `x-customer.empty-state` | `title`, `description`, `icon`, `tone` (`brand`, `warning`, `danger`), `code`, `headingLevel`; slot `actions` | Empty search and bookings closed. Error pages have their own layout in `errors/customer.blade.php` |
| `x-customer.icon` | `name`, `size`, `stroke` | Line icons, `aria-hidden` |

Other customer components: `x-customer.stepper` (−/+ quantity, 44 px; with `quiet` only + shows while the quantity is zero), `x-customer.help-link` (WhatsApp help in the plain header). `x-customer.booking-policy` is shared with the owner policy settings and keeps the owner tokens.

`x-customer.share-meta` (`title`, `description`, `url`, `image`, `business`) goes in the head of a page that people share.

`x-customer.landing.*` (`picture`, `price`, `service-name`, `stars`) belong to the landing page (D-036), which has its own document and `resources/css/customer/landing.css` and uses no `sf-*` class.

The shell's `@section('immersive')` is for design A pages that draw their own hero or step header; `@section('bottom_bar')` keeps room for a bottom bar (`'always'` when it also shows on desktop). `@section('cover')` marks the storefront, the only page with the full brand colour on top. The payment countdown is `sf-ring`. `sf-amount` is the one amount a page is about; `data-long` makes a long one smaller.
