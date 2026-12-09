# HostSailor staging preflight

This is a read-only host verification step for the staging deployment. It does not run migrations, change permissions, create keys, send mail, create backups, or alter content.

## Before running

1. Upload the release files to the staging document root.
2. In cPanel, create the MySQL database and database user, assign the required privileges, and configure the protected velora-private/database.php.
3. Configure velora-private/private-storage.php with absolute private-media and backup directories outside the document root. Create both directories and set them to 0700; set private configuration files to 0600.
4. Back up the staging database before applying migrations.
5. Apply the migrations using the documented migration runner. The runner refuses changed checksums for previously applied migrations.

## Run the read-only check

From cPanel Terminal, run:

```sh
php /home/CPANEL_USER/staging.velorapriveag.com/scripts/staging-preflight.php
```

Replace CPANEL_USER with the actual cPanel account directory. The script exits non-zero if a required PHP extension, database connection, migration checksum, private storage path/permission, MFA key (when MFA is already enabled), or required CLI worker is missing.

The script intentionally does not reveal database credentials or private key material. It also does not repair permissions or generate replacement encryption keys.

## Manual acceptance still required

A successful preflight is necessary but not sufficient. Record evidence for:

- HTTPS redirects and HSTS response header on the staging hostname.
- Apache rewrite behavior, private directory denial, dotfile denial and clean routes.
- Login, role denial, MFA enrollment/challenge/recovery and session revocation.
- Real test enquiries and booking writes/rollback using non-customer data.
- Controlled mailbox delivery, SPF/DKIM alignment and reminder worker behavior.
- Private-media upload, quarantine, reviewer release, member-specific authorization and direct URL denial.
- Database and file backup creation, then restore into a separate disposable staging database/directory.
- Desktop, tablet and mobile layout, keyboard navigation, screen-reader landmarks and browser console/network errors.
- Crawl all public routes and verify canonical URLs, sitemap, robots directives, localized route behavior and no public pricing leakage.

Do not use real payment details, real identity documents or unverified profile/availability data during staging acceptance. Do not deploy to production based solely on a successful automated preflight or CI run.