# Schema change log

The canonical schema is [`../trets.sql`](../trets.sql). Applied changes are listed
here in order; every change has its own folder beside this file containing the
delta and the full schema that results from it.

| No | Date | Change | Script | Local | Staging | Production |
|---|---|---|---|---|---|---|
| 000 | 2026-11-27 | Baseline: 15 tables, 2 views, reference + demo seed | `../trets.sql` (v0) | applied | - | - |
| 001 | 2026-11-27 | `user.must_change_password` for TRETS_01 forced password change | [`001_2026-11-27_add_must_change_password/`](001_2026-11-27_add_must_change_password/) | applied | - | - |
| 002 | 2026-11-27 | Index `ticket(created_by_user_id, ticket_create_date)` for U-04/U-01 | [`002_2026-11-27_add_ticket_creator_index/`](002_2026-11-27_add_ticket_creator_index/) | applied | - | - |

## Rules

1. **Never edit an applied change.** Corrections are a new numbered change.
2. A schema change updates **both** `../trets.sql` (fresh installs) and adds a
   new `NNN_YYYY-MM-DD_slug/` folder.
3. Each folder contains:
   - `NNN_YYYY-MM-DD_slug.sql` - the forward script (idempotent where possible,
     with purpose, rollback and verification in the header);
   - `schema_after.sql` - a copy of `../trets.sql` after the change, so the folder
     is self-contained.
4. Numbers are three digits and never reused.
5. Data-only corrections (for example removing a seed row) are recorded in the
   table above, not given a folder.
6. Apply in numeric order; `schema_after.sql` must equal the current
   `../trets.sql` after the last change.

## Baseline note

The initial `trets.sql` was delivered and imported before this convention existed.
It is recorded as **v000**. The first tracked change is **001**.
