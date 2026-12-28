# Customers CRM & reviews

Owns the owner's view of customers (one row per customer, kept from the bookings), internal customer notes, and customer reviews.

## Entry points

| Route | Code |
|---|---|
| `owner.customers` (Pelanggan page), `owner.customers.panel` (shared customer panel), `owner.customers.detail`, `owner.customers.note` | `Owner/OwnerCustomerController` → `Actions/Customer/ListCustomers`, `GetCustomerPanel`, `GetCustomerDetail`, `SaveCustomerNote` |
| `owner.reviews` (Ulasan page), `owner.reviews.reply`, `owner.reviews.toggle` | `Owner/OwnerReviewController` → `Actions/Review/GetReviewsPage`, `ReplyToReview`, `ToggleReviewVisibility` |
| `booking.manage.review` | `Customer/BookingManageController::storeReview` (Management access grant required) |

A customer is one row in `customers` per business and identity (ADR-0026). `App\Domain\Customer\CustomerIdentity` decides the identity from the booking (normalized email, else phone in one spelling through `PhoneNumber::stored`, else the booking; AC-PLG-01) and `CustomerDirectory` keeps the row, called by the `Booking` model. The customer shows the contact details of the newest booking and is listed while it has a booking. Counts and spending are read from the bookings, never stored.

Spending (rule 8, AC-PLG-02) is `Actions/Customer/SumCustomerPayments`: successful booking payments, each counted once, for bookings that are paid, completed or no-show. The list and the panel use it; a Kasir gets no spending figures or payment history (AC-PLG-03).

## Data

`customers`: `idtenant`, `identity` (unique together), `name`, `email`, `phone`, `notes` (internal); `bookings.idcustomer` points at it and `bookings_tenant_customer_idx` holds every column the list counts. `customers:link` repairs bookings written without a customer. `customer_notes` is unused and dropped by BQ-203. `reviews`: `idtenant`, `idbooking`, `rating`, `komentar`, `balasan`, `dibalas_pada`, `is_hidden`; one review per booking (unique index on `idbooking`, BQ-200).

## Evidence

`tests/Feature/Owner/CustomerManagementTest.php`, `Owner/CustomersPageTest.php`, `Customer/BookingReviewTest.php`.

BQ-143: the Ulasan page (`owner-portal.md` §8.11). It shows:

- the average and distribution from one grouped query;
- tabs Belum dibalas (no reply, empty reply counted as none, hidden reviews included; AC-ULS-02), Semua and Disembunyikan;
- search;
- 15 reviews per page;
- a link from each review to its booking.

Replies hold up to 1000 characters, with three suggested sentences chosen by the rating (4–5 positive, 1–3 negative). The review is looked up before validation, so another business's review answers 404. The booking page shows no reviews; the landing page shows them, without the hidden ones (AC-ULS-01). Evidence: `Owner/ReviewsPageTest`.

## Status

Functional: Implemented · Verification: Verified · Architecture: Target

## Known gaps

| Gap | Item |
|---|---|
| None open. A payment group shows one review form after its last session; one review per payment is the rule (D-040) | — |
