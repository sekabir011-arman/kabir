# Create the first Super Admin in cPanel

The first-run form asks only for a password and confirmation. The application
generates the username and creates the account using the existing administrator
tables and login system.

## Before opening the installer

1. Configure the application's database connection and `JWT_SECRET` in the
   protected server configuration outside `public_html`.
2. Make sure the administrator tables, `super_admin` role, permissions, session
   tables, audit table, and installation-lock table are present.
   - For a **new, empty database**, import `database/initial_schema.sql` into
     that database using phpMyAdmin.
   - For an **existing database**, create and verify a backup, then apply
     `public_html/api/auth/006_super_admin_canonical.sql` after the central
     administrator tables exist. It adds the bootstrap lock if absent,
     registers the public-content permissions, and removes only homepage,
     Hero, and announcement permission grants from non-Super-Admin roles. It
     does not create accounts or change account-role assignments.
   - The migration sets the bootstrap lock only when exactly one active,
     approved Super Admin assignment exists. If there are zero or multiple
     eligible accounts, it leaves the lock unchanged for manual review.
     Never import the fresh-install schema over production data.
3. In cPanel, use **Security → Directory Privacy** to password-protect
   `public_html/setup/super-admin`. The installer refuses requests unless
   cPanel's directory protection is active. Use HTTPS.

The Directory Privacy login is the owner-only gate; it is separate from the
installer form, which asks only for the Super Admin password and confirmation.
This prevents an anonymous visitor from claiming the first account.

## Create the account

1. On the login page, select **Admin** and choose **First-time Super Admin
   setup**, or visit `https://your-domain.example/setup/super-admin/` directly.
   Pass the cPanel Directory Privacy login when prompted.
2. Review the owner-only health report. It checks the PHP runtime, configured
   HTTPS/API origin, MySQL connectivity, required tables/columns/indexes,
   authentication/session schema, application foreign keys, role and
   permission definitions, migration ledger, frontend routes/assets, upload
   storage, and optional email configuration. Diagnostic output omits
   credentials and personal data.
3. Select **Run browser-to-API checks**. This sends safe GET requests to
   module endpoints, fetches the website root, and sends HEAD requests to
   deployed frontend assets. Public endpoints must return successful JSON
   matching the component's expected response shape. Protected endpoints must
   return a JSON authentication/authorization response; those responses prove
   the route is reachable, not that its authenticated data operation works.
   The server recomputes checks and requires a recent, CSRF-protected browser
   verification before it enables account creation.
4. Enter a password of at least 12 characters, confirm it, and select **Create
   Super Admin**.
5. Save the generated username shown once, for example `superadmin_001`.
   Existing usernames are skipped, so a later available suffix is used if
   needed. No deliverable email address or personal name is required. If a
   legacy schema requires a non-null email value, the installer uses a reserved
   `.invalid` address that cannot receive mail; it is not a verified contact.
6. Select the administrator login link, or visit
   `https://your-domain.example/login?portal=admin`, and sign in with the
   generated username and password. The existing login flow creates the normal
   session and opens `/Admin`. Verify the dashboard and each protected module
   needed by the deployment; the installer cannot authenticate as the new
   administrator or exercise protected reads/writes before account creation.
7. After confirming login, delete `public_html/setup/super-admin/` in cPanel
   File Manager. The database installation lock remains permanent even if the
   page or its configuration is later restored.

The password is hashed with PHP's `password_hash()` and is never stored in
plaintext, returned by the installer, or written to the audit event. The
username and password are not needed in `.env`; remove any old
`SUPER_ADMIN_USERNAME`, `SUPER_ADMIN_PASSWORD`, or
`SUPER_ADMIN_BOOTSTRAP_TOKEN` values from server configuration.

## Safety and errors

- The backend validates password length and confirmation; browser validation is
  only a convenience.
- CSRF protection, secure PHP sessions, HTTPS checks, and per-IP rate limiting
  protect installation requests.
- Account creation, role assignment, approved permissions, audit record, and
  permanent install marker are committed in one database transaction. Any
  failure rolls the transaction back.
- A database row lock prevents concurrent requests from creating duplicate
  Super Admins. If a Super Admin already exists, the page displays
  **“Super Admin is already installed. Initial setup is disabled.”** and
  reveals no account details.
- If readiness checks fail, do not insert an account manually. Confirm the
  database selection and apply the reviewed schema or migration; the page
  intentionally does not display SQL errors or internal paths.
- A missing canonical `super_admin` role, permission mappings, or lock row are
  safe metadata repairs performed inside the account-creation transaction.
  The existing-database migration is needed if the lock table or content
  permission registry itself is absent; it does not repair other missing
  application tables or columns.
  The installer does not create users for testing, change passwords, replay
  arbitrary migrations, or modify patient, appointment, prescription, or
  financial records.
- The legacy `schema_migrations` table is not a complete DDL migration
  registry. The report validates required schema effects directly and marks
  the incomplete history as a warning; it does not claim every migration is
  recorded or applied.
- The protected health endpoint works only before installation and returns
  HTTP 410 once the permanent lock is set. Remove the entire protected
  installer directory after use. Authenticated dashboard and module operations
  remain unverified until you sign in and test them as the new administrator.

The repository checks establish only the results shown by the protected
deployment report. They do not establish production acceptance until the
installer has run against the intended host/database, the generated login has
been tested, and the Super Admin dashboard and required authenticated module
operations have been verified. Never test this installer against a live
database until its schema and deployment have been reviewed.
