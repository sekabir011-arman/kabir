# Demo Deployment Guide

## 1. Create a dedicated database

Create a separate MySQL/MariaDB database and user. Never point `DEMO_MODE=true` at production.

The configured local demo environment uses a dedicated Docker MariaDB container named `kabir-demo-mysql` on `127.0.0.1:3307`. Its database credentials are stored only in the ignored `.env` file.

## 2. Import the schema

Import `database/initial_schema.sql`, then run all required module migrations in deployment order. Use the existing reconciliation and rollback SQL only when explicitly needed.

## 3. Configure PHP

Create an external `.env` containing database credentials and:

```text
DEMO_MODE=true
DEMO_APP_URL=https://demo.example.invalid
DEMO_CREDENTIAL_FILE=../DEMO_VERSION_LOGIN_CREDENTIALS.txt
JWT_SECRET=<long-random-secret>
```

The credential file must remain outside `public_html`.

## 4. Configure frontend

Set `public_html/env.json` API URL to `/api` and build the React application from `source_build/dr.armankabir-main/src/frontend`.

## 5. Seed demo data

```bash
php scripts/seed_demo.php seed
php scripts/seed_demo.php status
```

Repeated seed runs are idempotent. The first run creates and stores plaintext temporary passwords only in the protected credential file; repeated runs reload existing passwords instead of replacing them.

## 6. Reset demo data

```bash
php scripts/seed_demo.php reset
php scripts/seed_demo.php seed
```

Reset deletes only rows marked as demo records. It does not delete real rows.

## 7. Build and deploy

```bash
cd source_build/dr.armankabir-main/src/frontend
npm ci
npm run build
npm test
```

Upload the frontend build and `public_html` application contents to cPanel. Do not upload `.env`, credential files, source control metadata, logs, or phpMyAdmin.

## 8. Verify

Test administrator, doctor, patient, nurse, accountant, and classroom student logins. Verify role redirects, CRUD operations, uploads, downloads, appointments, enrollment approval, financial records, and reset safety.

