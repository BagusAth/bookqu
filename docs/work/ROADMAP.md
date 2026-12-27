# Roadmap

From the current state to a production-ready, maintainable BookQu. Each phase ends at a gate owned by a role (`AGENTS.md` → "Roles"); outside the gates developers and agents work through `docs/operations/workflow.md`. History of finished work is listed in [`done.md`](done.md); details are in Git.

## Current status (2026-12-28)

- **Build is complete** and every module is released (ADR-0024). Plan limits (`EntitlementRules`) and roles (`TenantPermission`) still apply.
- **Production runs the code of 2026-11-23** (`main`). `integration` holds everything finished since then and is the next release: the new plans (BQ-181), the reliability, booking and account work (BQ-182 to BQ-197), the database work (BQ-199 to BQ-202), sign-in and plan end dates (BQ-204 to BQ-206), hourly rentals (BQ-194), email reminders (BQ-207) and the new public home, demo and early access page (BQ-208). PR #108 brought the last part on 2026-12-28.
- **The formal launch is still open:** BQ-158 needs the operations track, a regression pass on staging and the Product Lead's go (D-018).
- **CI:** four jobs (quality, SQLite, MySQL 8, MariaDB 11.4) on every PR and before every production deploy; the deploy backs up the database first.

## What is left

| Order | Track | Items | Owner |
|---|---|---|---|
| 1 | **Next release** | `integration` to `main` as soon as the release steps of [BQ-158](BQ-158-first-production-release.md) allow it | Tech Lead (execution), Product Lead (go) |
| 2 | **New plans** | [BQ-181](BQ-181-freemium-plans.md) (D-032) is built; at the release check that nobody is on a retired plan (D-040) | Product Lead, Tech Lead |
| 3 | **Operations** | BQ-017 staging, BQ-019 backup and restore, BQ-020 scheduler and queue, BQ-021 mail and monitoring, BQ-022 production payment, BQ-074 step 2, [BQ-174](BQ-174-deploy-public-assets-and-storage-link.md) public files at deploy; the hosting bot check, which currently also stops payment webhooks (`docs/operations/operations.md` §8); TLS and `CUSTOM_DOMAIN_*` for own domains (`docs/operations/operations.md` §8); branch protection on `main` and `integration` | Tech Lead |
| 4 | **Database** | BQ-199 to BQ-202 are built and go out in one release, after the duplicate-slot check of `docs/operations/operations.md` §3; [BQ-203](BQ-203-drop-former-tables.md), which includes [BQ-198](BQ-198-drop-former-landing-page-columns.md), in the release after it, both before the launch | Tech Lead |
| 5 | **Legal pages** | BQ-210: texts matched to today's features, waiting for approval | Product Lead, Tech Lead |
| 6 | **Launch** | BQ-158: regression pass on staging against every `AC-*`, screen-reader pass, real mail clients | Tech Lead (execution), Product Lead (go) |
| 7 | **Early access** | Page is live (BQ-175) and sign-ups close by themselves on 31 January 2027 (BQ-185); invitations with the Premium trial are built and wait for the next release | Tech Lead, Product Lead |
| – | **Open product decisions** | D-003 (admin scope beyond payouts and refunds, postponed on 2026-12-28), the payout time and team names on the public pages (postponed), the remaining D-021 items, paying at the business (D-040) | Product Lead |

## Branches until the next two releases

| Branch | Contains | New work |
|---|---|---|
| `integration` | The first release: everything finished, up to BQ-210; **not** BQ-203 | Start a new branch from here |
| `agathan-rilis-kedua` | The second release: BQ-203 (with BQ-198) on top of BQ-199 to BQ-202 | None; it waits until the first release has been stable in production |
| `agathan` | A free workspace, equal to `integration` when it was set up on 2026-12-28 | Exploration; nothing depends on it |

The releases never go out together: the code of the first release is the way back when the second goes wrong, and it still uses columns that BQ-203 drops (ADR-0015). When the second release follows, merge `integration` into `agathan-rilis-kedua` first, keep every row of `docs/work/done.md` and run the whole suite. Remove this section after the second release.

## Phases

| Phase | Goal | Gate owner | State |
|---|---|---|---|
| **0 — Baseline** | Clean, reversible starting point | — | done (tag `baseline-2026-10-30`) |
| **1 — Working foundation** | Docs and workflow for team and agents | Tech Lead | done (BQ-000) |
| **2 — Architecture direction** | Target architecture as ADRs, backlog re-sequenced | Tech Lead | done (BQ-028, ADR-0004…0015) |
| **3 — Guardrails** | CI on MySQL/MariaDB, gated deploy, quality and architecture checks | Tech Lead | built; branch protection still open |
| **4 — Build the redesign** | Every epic E0–E6 item done; every acceptance criterion of `owner-portal.md` passes | Tech Lead (PR audits) | done (2026-11-16, PR #39–#63) |
| **5 — Launch** | Release v1.0.0 and stabilize (E7, D-018) | Product Lead (go/no-go), Tech Lead (execution) | next |
| **6 — Architecture alignment** | Structural refactor toward the ADRs | Tech Lead (PR audits) | done (BQ-016, BQ-034, BQ-035, BQ-075) |
| **7 — Cleanup** | Dead code, old branches | Tech Lead | withdrawn modules removed (BQ-157), legacy paths removed (ADR-0024); old branches per BQ-085 |
| **8 — Continuous evolution** | New features and routine care | per decision table | D-003, D-021 items, deposits and paying at the business (undecided, D-040) |

```text
0 → 1 → 2 → 3 → 4 → 5 → 8
                    └→ 6 (after launch) → 7
```

## 5 — Launch

1. Tech Lead completes BQ-017, BQ-019, BQ-020, BQ-021 and BQ-022 with recorded evidence (`docs/operations/operations.md` §2, §4, §5). The steps are tracked in BQ-158.
2. Regression pass on staging against every `AC-*` of `owner-portal.md`.
3. Product Lead gives the go.
4. Tech Lead opens the release PR `integration` → `main`, tags `v1.0.0` and finalizes `docs/operations/release-notes/v1.0.0.md`.
5. Production smoke test (`docs/operations/operations.md` §8–§9), then two weeks of close monitoring. Hotfixes: branch from `main` → PR into `main` → merge back into `integration`.

## 6 — Architecture alignment

Per item: characterization tests → refactor → architecture-test allowlist shrinks → domain file updated. Done when the allowlist is empty and core domains reach architecture status `Target`.

## 8 — Continuous evolution

- New capability: product change (Product Lead) → page contract in `owner-portal.md` → requirement → ADR if needed → BQ item → released when done; hiding a module needs Product Lead and Tech Lead approval (ADR-0024).
- Routine: weekly backlog review (Tech Lead); monthly dependency update and `composer audit`; quarterly domain-file freshness check; periodic restore test.
- Scalability triggers (`docs/technical/architecture.md` §14): VPS when a persistent worker is needed, Redis under load, object storage for multiple servers.
- Team trigger: more than three people → mirror the backlog in GitHub Issues/Projects.
