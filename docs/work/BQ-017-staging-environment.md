---
id: BQ-017
title: Create a staging environment
type: ops
status: in-progress
priority: P0
phase: 5
domain: —
requirements: []
invariants: []
launch-blocker: true
needs-lead-approval: false
depends-on: []
---

# BQ-017: Create a staging environment

Environment model decided in [ADR-0015](../technical/adr/ADR-0015-environments-and-release.md): staging on a HostData subdomain, deployed from `integration` after CI (ADR-0015 amendment), 2026-10-30. Tech Lead provisions the subdomain and secrets.

## Problem

There is no staging environment yet, so nothing can be tried on the real hosting before it reaches `bookqu.my.id`. The deploy workflow is ready; the subdomain, database and secrets are missing.

## Plan

Tech Lead provisions a staging subdomain on HostData (database, `.env` with sandbox payment keys, mail sandbox) and GitHub secrets; the agent adds a staging deploy workflow (for example on push to `integration` or a `staging` branch).

## Evidence

2026-11-01: deferred until after launch; waiting for the Tech Lead to provide the staging subdomain, database and secrets. The launch-blocker flag is unchanged; the Tech Lead decides its release-gate disposition.


2026-11-04: agent scope implemented in deploy-staging.yml. Integration pushes run the reusable CI suite exactly once and deploy only after all checks succeed and the repository variable STAGING_ENABLED is true. Releases use staging-only shared configuration and storage; a failed smoke check restores the previous code link. Schema rollback is manual per ADR-0015.

Setup, in this order (D-040 point 1 confirms staging before the first release):

1. **Hosting panel, Tech Lead:** create the HTTPS subdomain, an empty database with its own user, and turn the bot check off for the subdomain.
2. **Server, Tech Lead:** run `scripts/staging-setup.sh` once with the address and the folder of the subdomain. It creates `~/bookqu-staging`, a private `shared/.env` with a new `APP_KEY` and points the subdomain at `current/public`. Then fill in the SingaPay sandbox values and the mail server in that `.env`.
3. **GitHub, Tech Lead:** environment `staging`, limited to `integration`, with the secrets `STAGING_SSH_HOST`, `STAGING_SSH_USER`, `STAGING_SSH_PORT`, `STAGING_SSH_KEY`, `STAGING_SSH_KNOWN_HOSTS` (verified host key) and `STAGING_APP_ROOT` (printed by the script), the environment variable `STAGING_URL` without a trailing slash, and last the repository variable `STAGING_ENABLED=true`.
4. **First deploy:** run the workflow again or merge into `integration`. Then install the two cron lines and load the sample data the script prints. The sample accounts have a known password, so staging never holds real data.
5. **Agent:** check every page and flow against the `AC-*` of `owner-portal.md` and the steps of BQ-158, and fix what fails.

Verification: parsed both workflow YAML files, checked the integration branch and reusable-test gates, and ran bash syntax checks on runner and remote scripts. SQLite 715 tests, Pint and PHPStan passed.
