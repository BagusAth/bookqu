# Work

The backlog: every planned, active and finished piece of work, one file per item. The process is in `docs/operations/workflow.md` §3–§5 (work items are for the heavy lane); the phases are in `ROADMAP.md`.

## Files

| File | Purpose |
|---|---|
| `ROADMAP.md` | Phases, gates and which items belong to each phase |
| `_TEMPLATE.md` | Template for a new item |
| `BQ-NNN-slug.md` | One work item (front matter + problem, plan, evidence) |
| `done.md` | One row per closed item: finished, or rejected / merged into another item |

## Finding work

```bash
grep -l "status: proposed" docs/work/BQ-*.md          # waiting for a decision
grep -l "launch-blocker: true" docs/work/BQ-*.md      # must be done before launch
grep -l "phase: 4" docs/work/BQ-*.md                  # items of one phase
grep -l "domain: payment" docs/work/BQ-*.md           # items of one domain
```

## Rules

- New item: copy `_TEMPLATE.md`, take the next free number (`git grep -ohE "BQ-[0-9]{3}" -- docs/work | sort -u | tail -3`, and check open PRs), never reuse a number.
- `status` changes only as described in `docs/operations/workflow.md` §4–§5; the role named in `approval` (older items: `needs-lead-approval`) decides before work starts.
- Evidence (tests, commands, PR, manual checks) is written into the item before it is set to `done`. Closing it means adding one row to `done.md` and deleting the file.
