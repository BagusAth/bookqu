---
id: BQ-180
title: Let an owner invalidate a leaked customer link
type: feature
status: proposed
priority: P1
phase: 5
domain: customer-access
requirements: [FR-MANAGE-010]
invariants: [INV-TOK-01]
lane: heavy
approval: tech-lead
decision:
launch-blocker: false
depends-on: []
---

# BQ-180: Let an owner invalidate a leaked customer link

## Problem

ADR-0006 and FR-MANAGE-010 require a way to invalidate the access links of a reservation. `App\Actions\CustomerAccess\RevokeCustomerAccess` exists and is tested, but nothing calls it. The owner action "Kirim ulang tautan" (`OwnerBookingController::resendLink`) sends an extra link and leaves the old one valid. It was deferred in BQ-001 without a follow-up item.

## Plan

1. Owner action on the booking panel that revokes the whole reservation family and sends a new link, behind the ability used for resending.
2. Confirm dialog that says old links stop working.

## Tests

The old link answers as revoked, the new link works, another tenant gets 404, and every role follows `TenantPermission`.
