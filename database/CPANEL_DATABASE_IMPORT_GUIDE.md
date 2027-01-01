# cPanel database import guide

## Current status

Use `database/initial_schema.sql` as the only SQL schema source for a fresh
MariaDB 10.11 database. The standalone repair migration SQL files have been
consolidated into this schema.

The reported cPanel server is MariaDB 10.11.13-MariaDB-cll-lve. The phpMyAdmin connection details show a connected account name different from the intended application database username `drarmank_arman`; verify which exact cPanel-created username should be configured as `DB_USER`. No phpMyAdmin session URL or account was accessed by this audit.

The correct next step is to obtain a **structure-only** SQL export of the old application database, or an authoritative DDL package for all missing core tables. Do not include any table rows, users, passwords, tokens, sessions, patients, clinical information, appointments, staff records, or financial data in that export.

## Obtain a structure-only export

In cPanel phpMyAdmin:

1. Select the old application database only to export its definitions; do not run SQL against it.
2. Choose **Export → Custom** and select application tables only (not phpMyAdmin's `pma__*` tables).
3. Select **Structure only**. Ensure data/rows are not selected.
4. Include `CREATE TABLE` definitions and indexes/constraints. Do not include `INSERT`, `REPLACE`, credentials, account/session rows, or database-specific environment values.
5. Review the export locally before sharing it. A `--no-data` dump is acceptable only after verifying it contains no row inserts or sensitive values.

The export is a structure reference, not permission to copy old table data or to alter the old database. If the old database cannot be used, supply an authoritative schema package from the application maintainer instead.

## Create the target in cPanel after the schema is approved

1. In **MySQL Database Wizard**, create the new database `drarmank_arman` and the confirmed application database user. cPanel may apply an account prefix, so use the exact username displayed for that database user rather than assuming it matches the database name.
2. Assign that user to only the new database, with the privileges required by the application. Do not grant access to the old database.
3. Wait for the reviewed, validated `database/initial_schema.sql`. Import that exact file into the selected new database using phpMyAdmin's Import tab. Do not import the old schema export or any upgrade/rollback file as a substitute.
4. Confirm the imported table list and foreign-key definitions in phpMyAdmin before pointing the application at the database.
5. Set the application configuration in the external `.env` (outside `public_html/`): `DB_HOST=localhost`, `DB_NAME=drarmank_arman`, `DB_USER=<confirmed cPanel database username>`, and the host-issued `DB_PASS`. Set a strong independently generated `JWT_SECRET`; do not commit or paste either secret into the repository.
6. Do not put credentials in `public_html/env.json`, source control, SQL seed files, or a browser-accessible file. Verify the config path and permissions without displaying secret values.
7. Provision the first administrator only through a reviewed secure one-time process after the account schema and role model are verified. No default administrator or hardcoded password is provided by this audit.

## Files that are not initial import files

- Module API migration endpoints are runtime compatibility checks, not SQL
  sources. Do not run historical or rollback SQL unless an explicit database
  change is reviewed and approved.

## Import verification

Do not claim success until the final schema has been tested against a disposable local MySQL/MariaDB instance at a version compatible with the cPanel server, imported into an empty database, and checked for expected tables, indexes, unique constraints, and foreign keys. This repository environment has no MySQL/MariaDB client/server or PHP `pdo_mysql`, so no database import was performed here.
