# Bug and Repair Report

## Repaired

1. Demo classroom seeding was incomplete. The seeder now prepares two approved synthetic student accounts and approved enrollment requests.
2. Demo appointment seeding prepared only pending/confirmed cases. The seeder now prepares pending, confirmed, completed, and cancelled cases.
3. Demo reset support now includes classroom student and enrollment tables.
4. Demo migration now supports demo markers on classroom student and enrollment tables.

## Existing findings

| Severity | Finding | Classification |
|---|---|---|
| High | No `.env` or database credentials are available locally | Not testable |
| High | Live login and role permissions cannot be verified without MySQL and a running PHP server | Not testable |
| Medium | `npm run typecheck` has existing bigint/number and unknown-cast errors | Bug |
| Medium | phpMyAdmin is included in the deployment tree | Security issue |
| Medium | `/Admin/Uploads`, `/Admin/Archive`, `/Admin/Roles` need live implementation verification | Partially working |
| Medium | Demo seeder cannot run against production because `DEMO_MODE` must be enabled | Working safety control |
| Low | npm audit reports dependency vulnerabilities | Security issue |

No live database was modified.

