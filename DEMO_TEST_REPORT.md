# Demo Test Report

## Passed

- Frontend production build: passed
- Frontend unit tests: 18 files, 85 tests passed
- PHP API syntax: 388 PHP files passed syntax checking
- Git working tree remains free of credential files
- Dedicated local MariaDB demo database created and seeded
- 34 demo accounts created across all configured login-role variants
- All 34 demo accounts passed real PHP login endpoint tests
- Repeated seeding created 0 duplicates
- Demo reset deleted 78 explicitly marked demo records
- Reset followed by re-seeding restored 72 demo records and 34 accounts
- Credential file exists with mode `600`

## Failed

- Frontend typecheck: fails on existing TypeScript bigint/number and unknown-cast errors
- Dependency audit: npm reports 9 vulnerabilities

## Blocked / not tested

- Database migration execution against external cPanel/MySQL hosting
- Login verification outside the local PHP server
- PHP HTTP endpoint testing
- Role permission bypass testing
- SQL injection and XSS testing
- File upload/download testing
- Browser desktop/mobile testing
- Demo reset safety against a live database

The blockers require a dedicated demo database and PHP runtime. No live production database was accessed or modified.
