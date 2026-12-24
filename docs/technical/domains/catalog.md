# Catalog (services & categories)

Owns what customers can book: services and their categories.

## Entry points

| Route | Controller |
|---|---|
| `owner.services*` (Layanan page, tabs Layanan and Kategori); the `/owner/programs` bookmark redirects permanently to `owner.services` with its query string | `Owner/OwnerServiceController` |
| `owner.services?tab=staf` and `owner.services.staff.*` (Tab Staf, ability `services.manage`) | `Owner/OwnerStaffController` |
| `owner.categories*` (`GET` renders the Layanan page on its Kategori tab) | `Owner/OwnerCategoryController` |
| Storefront `customer.booking.*program` | `Customer/BookingController::showServiceSelection`, `selectService` |

## Operations

`Actions/Service/CreateService` (checks `EntitlementRules::canCreateService`), `UpdateService`, `DeleteService` (refuses when the service has any booking, cancelled ones included, checked under the tenant lock: FR-SERVICE-006, AC-LYN-02), `ToggleServiceStatus`, `GetServicesPage` (page data and the usage meter from `EntitlementRules::canCreateService`).

`Actions/Category/CreateCategory`, `UpdateCategory`, `DeleteCategory` (refuses while any service uses the category), `ToggleCategoryStatus`. Category colours come from `App\Support\CategoryColor`.

`Actions/Staff/SaveStaff` (plan limit under the tenant lock through `EntitlementRules::canActivateStaff`), `PutStaffFirst`, `DeleteStaff` (refuses while the person has any booking), `GetStaffPage`. How staff take part in a booking: `booking.md`.

## Data

`services`: `idtenant`, `namalayanan`, `harga`, `durasi`, `deskripsi`, `kapasitas`, `satuan_harga`, `satuan_durasi`, `idcategory`, `is_active`, `is_popular`, `image_url`. `categories`: `idtenant`, `name`, `slug`, `description`, `color`, `image_url` (public disk `categories/`), `sort_order` (storefront order, then name), `is_active`. Pivots to units, staff and additional items. `staff`: `idtenant`, `name`, `image_path` (gallery file), `is_active`, `position` (owner's order), `working_hours` (JSON, ISO weekday => start and end; null follows every open slot).

`Service::hasActiveFulfillment()` always answers true since BQ-157.

BQ-194: `services.booking_mode` is chosen by the owner. `private` ("Disewa satu pihak") sells the slot to one party for one price and stores capacity 1, or the number of parallel bookings when the service has staff. `shared` ("Dipakai bersama per orang") sells seats per person. `null` is an older service with capacity above 1: it works as `shared` until the owner chooses. `max_people` is information for customers only. Rule: `App\Domain\Booking\BookingMode`. Evidence: `Owner/ServiceBookingModeTest`.

## Cache

`tenant:{id}:services:active`, `tenant:{id}:service:{id}` (`App\Support\ServiceCache`).

## Evidence

`tests/Feature/Actions/ServiceActionsTest.php`, `Owner/ServiceManagementTest.php`, `Owner/ServicesDomainEndToEndTest.php`, `Owner/OwnerModulesCrudTest.php`.

BQ-114: changing a service's `durasi` affects only slots created afterwards; existing slots and bookings keep their stored range (`Domain/Booking/BookingTimeRange`, evidence `Customer/BookingTimeRangeAfterDurationChangeTest`).

BQ-162: the service form adds "Buka slot otomatis" (`services.auto_open_slots`, default off; see `schedule.md`).

Promo (`owner.promos`, `Owner/OwnerVoucherController`, `Models/Voucher`): FR-VOUCHER-006 (BQ-162) adds optional `valid_days` (ISO days, comma separated), `valid_from_time` and `valid_until_time`. `Voucher::coversSlot` checks one slot start; `BookingPricing::quote` refuses the code unless every slot of the booking is covered, so the payment amount never includes a discount outside those hours. Evidence `Owner/QuietHourPromoTest`.

BQ-132: the Layanan page (`owner-portal.md` §8.6) replaces the programs and categories pages. Service form fields: name, category, base price and `satuan_harga`, duration and `satuan_durasi`, description, image, popular, active; unit links are sent back unchanged (edited on the Unit page, BQ-152). Evidence `Owner/ServicesPageTest`.

## Status

Functional: Implemented · Verification: Verified · Architecture: Target

## Known gaps

| Gap | Item |
|---|---|
| Legacy "program" naming in the controller and storefront booking flow | BQ-036 |

BQ-150 backend: add-ons linked to the selected service can enter the booking quote when the module and plan allow it. A null stock in the existing owner form means unlimited. Finite stock accounts for pending payment reservations and is decremented on settlement.
