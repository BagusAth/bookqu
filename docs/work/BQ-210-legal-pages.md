---
id: BQ-210
title: Match the privacy policy and the terms to today's features
type: product-change
status: in-progress
priority: P1
phase: 5
domain: public-site
requirements: []
invariants: []
lane: light
approval: product-lead
decision: D-040
launch-blocker: true
depends-on: []
---

# BQ-210: Match the privacy policy and the terms to today's features

## Problem

Both pages are dated 24 September 2026. Since then BookQu gained Google sign-in, early access, email reminders, own domains, Google Calendar, Analytics and Meta Pixel, payouts, fees and the free Basic plan, which the texts do not mention.

## Plan

1. Rewrite both pages from what the code does today, in plain Indonesian, on their own branch.
2. The Tech Lead and the Product Lead approve the text before it is merged. A legal adviser is recommended for the terms.

## Invariants at risk

None.

## Tests

`PublicSite/PrivacyPolicyTest`, `PublicSite/TermsConditionsTest`.

## Docs to update

`docs/work/ROADMAP.md`.

## Evidence (fill when done)
