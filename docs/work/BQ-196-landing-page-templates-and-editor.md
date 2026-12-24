---
id: BQ-196
title: Give the landing page four templates and an editor
type: product-change
status: in-progress
priority: P1
phase: 8
domain: public-site
requirements: [FR-PUBLIC-007]
invariants: [INV-TEN-01, INV-SUB-01]
lane: heavy
approval: product-lead
decision: D-036
launch-blocker: false
depends-on: [BQ-195]
---

## Problem

The landing page offered three near-identical templates with one headline, one banner and three switches. An owner could not make it look like their own business.

## Plan

1. Store a draft and a published design with a revision; convert the existing rows to the closest new template. The former columns stay for one release (ADR-0015).
2. Draw four templates (Arena, Etalase, Teduh, Bingkai) from the business's own data, with drawings where there is no photo.
3. Give the owner an editor with a live preview: template, colours and style, sections and content, undo, automatic draft, publish.
4. Keep the plan gate, the role gate and the tenant checks on the server.

5. Audit of 2026-12-25: keep the change made just before hiding the page; redraw the preview after hiding, discarding or starting over (the menu's own `show()` ran instead); let today's status follow the clock; make uploaded photos smaller; open the schedule from a service; add a picture and the right addresses for shared links and search engines; draw futsal, football and vehicle services correctly; stop repeating the description; name the right page in the review messages; read image use once in the gallery.

## Invariants at risk

- INV-TEN-01: service, voucher and image ids in a design are checked against the business on every save; the page reads only through the tenant scope.
- INV-SUB-01: the editor, saving and the public page keep using the landing page capability.

## Tests

`Unit/Domain/LandingDesignTest`, `Unit/Support/LandingPaletteTest`, `Customer/LandingPageContentTest` (new); `Owner/LandingPageAndDomainTest`, `Customer/OwnDomainLandingPageTest` (rewritten for the new design).

## Docs to update

`product-decisions.md` (D-036), `requirements.md` (FR-PUBLIC-007), `owner-portal.md` §8.9, `domains/public-site.md`, `peta-kode.md`, `.ai/rules/frontend.md`, customer components README.

## Follow-up

Drop the former columns of `tenant_landing_pages` in the release after this one.

## Evidence (fill when done)

- 2026-12-25: whole suite on SQLite, 1,560 tests passed (PHP 8.4.25); the landing page tests also passed on MySQL (35 tests); PHPStan and Pint clean; `npm run build` done.
- Browser, 1440 and 375 px, demo business: editor (template, colours, text, clicking the preview, order, free section, undo, automatic save, publish, discard, start over, take offline) and the Halaman depan tab; no console errors, no horizontal overflow. The four templates were drawn for all 18 local businesses.
- Still open: a look at a real connected domain, and the whole suite on MySQL (CI).
