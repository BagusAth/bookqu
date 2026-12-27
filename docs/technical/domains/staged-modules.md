# Module registry & owner shell

Which modules are switched on, and the frame around every owner page: sidebar, top bar, phone navigation and search. Every module is released ([ADR-0024](../adr/ADR-0024-all-modules-released.md)).

## Module registry

`config/modules.php` holds one state per module: `units`, `capacity`, `no-show`, `promos`, `add-ons`, `team`, `booking-page`, `reports`, `refunds`, `help`, `api`, `integrations`, `balance`. Each reads `MODULE_<NAME>` with the default `released`, as an emergency switch per environment.

| State | `module:<name>` middleware (`EnsureModuleReleased`) |
|---|---|
| `released` | Lets the request through |
| `locked` | GET shows the lock page, writes answer 403 |
| `hidden` | Every route of the module answers 404 |

`App\Domain\Modules\ModuleRelease` reads the state and treats an unknown value or a missing module as `hidden`. When a module may be hidden: `docs/product/product.md` §8.

Routes apply three gates in this order ([ADR-0021](../adr/ADR-0021-release-gating-after-the-owner-portal-redesign.md)): module, plan (`subscription:<feature>`, `EntitlementRules`), role (`TenantPermission`).

## Owner navigation

`config/owner-navigation.php` is the one definition of the sidebar. `GetOwnerNavigation` filters it on the server: a menu the role may not open or whose module is hidden is left out, a menu above the plan is shown with a lock, and Unit is left out when the plan has no units.

`Actions/Owner/GetOwnerShell` prepares the whole owner shell once per request from that definition (view composer on `owner.layouts.app`): the sidebar groups, the phone bottom bar (Beranda, Kalender, Catat, Booking, Lainnya) and its "Lainnya" sheet, one active menu by route name (`match` prefixes in `config/owner-navigation.php`, longest wins), menu badges (bookings needing a decision, the slot runway warning, unanswered reviews, trial days left), the account menu and the storefront link (`CustomerBookingRoutes`). A locked menu opens the shared upgrade prompt. The top bar's search (`owner.search`, tenant-scoped) and "Catat booking" (its own page, `owner.bookings.create`, with `owner.bookings.walkin-slots`) are FR-SHELL-002. Evidence: `Owner/OwnerAppShellTest`, `Owner/OwnerSidebarNavigationTest`.

## Removed modules

Staff and resources in their old form and the payment gateway of a business were removed (BQ-157, D-011, D-016). Bookable staff is a new feature with new `staff` and `service_staff` tables (`booking.md`); resources became units (ADR-0017). Old addresses redirect as listed in `docs/product/owner-portal.md` §10.2; `/owner/resources` and `/owner/staff*` answer 404.

## Status

Functional: Implemented · Verification: Verified · Architecture: Target

## Known gaps

None open.
