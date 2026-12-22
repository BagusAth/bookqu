---
paths:
  - docs/**
  - AGENTS.md
  - .ai/rules/**
  - README.md
---

# Documentation

Context: `docs/operations/workflow.md` §9 and §11.

## Authority
`AGENTS.md`, the documents in `docs/product/`, `docs/technical/` and `docs/operations/`, `.ai/rules` and ADRs change only with Tech Lead approval (heavy lane). Work items (`docs/work/BQ-*.md`), `docs/work/done.md`, domain files, `docs/technical/peta-kode.md` and `README.md` may be updated as part of the task they describe. `docs/product/product-decisions.md` is the exception: entries may be added in any lane through the developer, but only the Tech Lead records the Product Lead's answer (`docs/operations/workflow.md` §5). Accepted ADRs are historical records: do not rewrite them; supersede or amend instead. A finished work item becomes one row in `docs/work/done.md` and its file is deleted.

## Keep the folder small
Add a document only when no existing one can hold the content and it stays true for long. Do not commit prototypes, audit reports, screenshots or session plans. Update `docs/technical/peta-kode.md` when a folder or a feature's files move.

## Language and roles
Authority docs, rules and ADRs are English; `README.md`, `docs/README.md`, `docs/technical/peta-kode.md`, `docs/work/done.md`, `docs/product/product-decisions.md`, release notes and UI copy are Indonesian. Name roles (Product Lead, Tech Lead, Developer), not people, outside the roles table in `AGENTS.md`.

## One rule, one place
Do not copy a rule into a second document; link to its home. Keep IDs stable (`FR-`, `BR-`, `NFR-`, `INV-`, `BQ-`, `ADR-`, `D-`).

## Current versus target
`docs/technical/domains/` describes what exists now, with evidence; `docs/technical/architecture.md` describes the target. Status changes need evidence.

## Boost block
Never edit inside the Laravel Boost block of `AGENTS.md`; `php artisan boost:update` rewrites it. The BookQu section above it is preserved **only if it never contains Boost's literal opening or closing tag** — Boost matches the first occurrence with a regex and would overwrite everything from there. After editing `AGENTS.md`, run `php artisan boost:update` and confirm the BookQu section is unchanged.

## Rule files
Each file in `.ai/rules/` starts with `paths:` front matter. After adding or changing globs, regenerate the index:
`php artisan tinker --execute 'app(\Laravel\Boost\Rules\RuleRepository::class)->writeIndex();'`
