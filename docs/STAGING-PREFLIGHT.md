# HostSailor staging preflight

This is a read-only host verification step for the staging deployment. It does not run migrations, change permissions, create keys, send mail, create backups, or alter content.

## Before running

1. Upload the release files to the staging document root.
2. In cPanel, create the staging MySQL database and least-privilege user. Prefer `velora-private/.env` for the database settings; preserve any existing protected legacy config during migration.
3. Configure absolute private-media and backup directories outside the document root. Create both directories and set them to 0700; set populated private configuration/key files to 0600.
4. Back up the staging database and verify a restore before applying any migration.
5. For a fresh empty database only, import `database/database.sql` once; it contains migrations 001–042. For an existing database, inspect `schema_migrations`, compare checksums and apply only verified pending migrations 001–042 in numeric order. Never import the bundle over populated data. Never import the fresh-install bundle over populated data. Do not blindly rerun migration 006 after a partial failure; inspect the actual schema. For historical migration 018 checksum differences, verify all affected table definitions before reconciling history.

## Read-only CLI check (optional)

The repository includes scripts/staging-preflight.php for a hosting operator or developer who has PHP CLI access. It is not required for the cPanel deployment and must not be exposed as a public web endpoint.

If a CLI is available, the command is: php /home/CPANEL_USER/staging.velorapriveag.com/scripts/staging-preflight.php

**For this HostSailor workflow, do not assume cPanel Terminal or SSH is available.** If the account has no Terminal, skip this optional script. Do not try to run it from a browser. Use the cPanel-only checks below instead.

## cPanel-only checks (no Terminal or SSH)

1. **PHP version and extensions:** In MultiPHP Manager, select PHP 8.5 or 8.6 (PHP 8.4 is an acceptable fallback while security-supported). Confirm `pdo_mysql`, `dom`/XML (`DOMDocument` and `DOMXPath`), `simplexml`, `fileinfo`, GD with WebP support, `sodium`, `zip`/`ZipArchive`, `zlib`, `openssl` and `curl`. DOM/XML is required for the CMS sanitizer and profile/service rendering; GD/WebP for secure image processing; Sodium and ZipArchive for encrypted file backup/restore; cURL and SimpleXML for SEO crawling, remote backups and webhook delivery.
2. **Database:** Use phpMyAdmin to confirm migrations 001–042 are recorded once in `schema_migrations`, with no duplicate versions or checksum mismatches. Never import `database/database.sql` over a populated database. Use the Super Admin dashboard and relevant admin pages to confirm the configured database connects.
3. **Private configuration:** In File Manager, confirm velora-private/ and the private storage directories are outside the document root and set to 0700; populated config/key files must be 0600. Confirm /velora-private/ and direct config URLs return 403/404.
4. **Workers:** If cPanel Cron Jobs is available, configure each worker only after confirming the PHP CLI path with HostSailor. Run a controlled staging test using non-customer data, inspect the worker log/queue, then disable or set the intended schedule. If Cron Jobs or PHP CLI is unavailable, keep scheduled automation disabled and use the documented manual admin workflows.
5. **Mail:** Configure a mailbox controlled by the business, verify SPF/DKIM with the mail provider and submit a test enquiry. Do not enable customer reminders until delivery is confirmed.
6. **Apache and HTTPS:** Open the staging site and admin login over HTTPS. Confirm clean routes, direct private-directory denial, dotfile denial and security headers in browser developer tools. Host-specific HSTS behavior must be verified before production.
7. **Profile publication:** Imported Legacy Review profiles must remain hidden. Verify the required age, identity, written-consent and image-release evidence, scan/review states, availability and approved public photographs before publishing any profile.
8. **Browser acceptance:** Test public routes and critical forms on desktop, tablet and mobile; check keyboard navigation, screen-reader labels, browser console/network errors, sitemap, robots, canonical URLs and absence of public pricing.

Do not use real payment details, real identity documents or unverified profile/availability data during staging acceptance. Do not deploy to production based solely on a successful automated preflight or CI run.
