# SQL Consolidation Report

## Scope

Audited application SQL sources and API migration references. The repository now
uses `database/initial_schema.sql` as the only application SQL schema source.

## SQL Inventory

Before consolidation:

- `database/initial_schema.sql`
- `database/migrations/20270101_history_visit_associations.sql`
- `database/migrations/20270101_prescription_emergency_safety.sql`
- `public_html/api/auth/006_super_admin_canonical.sql`

All three standalone repair/migration SQL files have been removed.

Vendor phpMyAdmin upgrade SQL under `public_html/phpmyadmin/sql/` was not
changed. It belongs to the phpMyAdmin package and is not an application schema
source.

## Consolidated Content

`database/initial_schema.sql` now includes:

- History visit-association columns and indexes.
- Prescription emergency snapshot, allergy, and idempotency columns.
- Prescription medication controlled-drug and brand columns.
- Visit idempotency support.
- Emergency disposition table.
- Notification patient, visit, prescription and source-key columns.
- Canonical Super Admin bootstrap lock and role/permission seed definitions.

## API and Migration Audit

- Most PHP migration endpoints are compatibility guards that report schema
  initialization must use `database/initial_schema.sql`.
- No application SQL migration file remains under `public_html/api`.
- Documentation no longer directs cPanel deployments to standalone migration
  SQL.

## Deployment Rule

For a new database, import only `database/initial_schema.sql`.

Do not import:

- phpMyAdmin vendor upgrade SQL
- standalone rollback or reconciliation SQL
- module PHP migration endpoints as substitute schema imports

Before any existing-production database change, inspect the live schema and
prepare a separately approved backward-compatible upgrade. No destructive SQL
was executed or added to this consolidation.
