# ADR-0026: Customer rows and one link between payments and bookings

> **Status:** Accepted
> **Date:** 2026-12-27
> **Decider:** Tech Lead (agathan)
> **Work item:** BQ-201

## Context

Customers were derived from bookings each time: every page, report and search computed an identity (email, else phone, else the booking) for all bookings of the business and grouped them. With 50,000 bookings the Pelanggan page took about 3 seconds and sorting by spending 5 seconds, and no index can help an expression over three columns.

A payment and its bookings pointed at each other: `bookings.idpayment` (the whole group) and `payments.idbooking` (one booking). Every reader had to combine both.

## Options

1. **Keep deriving customers, with a stored identity column** — no new table, but contact details and notes still need a second place and the name stays a guess.
2. **A `customers` table with stored totals** — fastest list, but totals can drift from the bookings and payments.
3. **A `customers` table without totals** — figures are counted from an index that covers them.

## Decision

Option 3.

1. A customer is one row in `customers`, unique on (`idtenant`, `identity`). `CustomerIdentity` alone decides the identity; `CustomerDirectory` alone writes the row, called by the `Booking` model on create and when contact details change.
2. `bookings.idcustomer` links a booking to its customer. The booking keeps the name, phone and email filled in at the time. The customer shows those of its newest booking.
3. Readers group by `idcustomer`. Booking counts and spending are never stored.
4. The owner's internal note lives in `customers.notes`.
5. A customer is listed only while it has a booking.
6. `bookings.idpayment` is the only link between a payment and its bookings.
7. `customer_notes` and `payments.idbooking` stay unused for one release (ADR-0015) and are dropped by BQ-203. After a rollback and a new release, `customers:link` links the bookings written in between; the BQ-203 migration carries over notes and payment links before it drops them.

## Consequences

- Two visible changes: a customer is shown under the name of the newest booking, and the customer search matches that name and contact.
- The same person with another email is still another customer; merging is not part of this decision.
- A write that bypasses the `Booking` model must link the customer itself.
- Enforced by `CustomerDirectoryTest` and the unique index.
