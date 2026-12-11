# Velora Privé — Testing Guide

## Automated verification in GitHub Actions

The Project checks workflow runs on PHP 8.3, 8.4, 8.5 and 8.6. It lints PHP sources discovered by the workflow, checks JavaScript syntax, runs the PHP regression suite and validates protected project data. The suite includes dedicated coverage for the central bootstrap, project-local environment configuration, database setup, member storage and encrypted member-data backup, Super Admin access/MFA, profile publication safeguards, CMS and homepage editing, business identity, localization, privacy/retention, booking and operational workers.

The Database installer integration workflow imports database/database.sql into a newly created empty MySQL 8.0 database and verifies the 35-entry migration registry, checksum format, foreign keys and selected schema/content invariants.

The staging PHP handler must provide `pdo_mysql`, `dom`/XML (`DOMDocument` and `DOMXPath`), `simplexml`, `fileinfo`, GD with WebP, `sodium`, `zip`/`ZipArchive`, `zlib`, `openssl` and `curl` for the full feature set. CI results prove only the repository state and runner environment that were tested. They do not prove the HostSailor cPanel PHP handler, Apache/LiteSpeed configuration, actual database grants, browser behavior, mail delivery, cron execution, private filesystem permissions, accessibility, performance, penetration resistance or backup restoration.

## Local commands (when a shell is available)

Run from the repository root:

```sh
while IFS= read -r -d '' file; do php -l "$file" || exit 1; done < <(find . -type f -name '*.php' -not -path './.git/*' -print0)
while IFS= read -r -d '' file; do node --check "$file" || exit 1; done < <(find assets -type f -name '*.js' -print0)
php tests/bootstrap-test.php
php tests/environment-config-test.php
php tests/project-local-private-config-test.php
php tests/database-schema-test.php
php tests/database-installer-test.php
php tests/htaccess-routing-test.php
python scripts/validate_project.py
```

The full authoritative test command list is maintained in .github/workflows/project-checks.yml; use that workflow rather than relying on this abbreviated smoke-test list.

## cPanel staging verification (no Terminal/SSH required)

- Create a separate staging database. For a fresh empty database only, import database/database.sql once through phpMyAdmin. Never import it over populated data.
- For an existing database, back up first, inspect schema_migrations, and apply only pending migrations using the authenticated Super Admin migration manager. Inspect actual schema after any partial migration failure.
- Verify project-local velora-private/.env permissions and direct HTTP denial before adding secrets.
- Verify PDO MySQL connectivity, database grants, expected tables and current migration checksums.
- Test admin login, password change, MFA, role boundaries, CSRF rejection, rate limiting, session revocation and audit history.
- Test contact, booking and membership persistence using synthetic data. Verify email delivery separately; the current transport is PHP mail(), not authenticated SMTP.
- Test the 35 profile routes, original 24 directory cards and twelve owner-selected VIP profiles without publishing profiles lacking required consent, age, image-rights and safeguarding evidence.
- Test homepage/page draft preview, publishing, revisions, business identity visibility controls, logo/favicon uploads and rollback-to-draft behavior.
- Test private media authorization, quarantine, scan evidence, upload validation, path traversal/symlink rejection and verified takedown.
- Test localization, canonical URLs, /sitemap.xml, robots policy, translated route metadata and reciprocal hreflang coverage.
- Test cPanel Cron Jobs, scheduled reminders/publishing/retention, backup creation, remote replication if enabled, and a full decrypt/restore rehearsal.
- Test desktop/mobile layouts, keyboard-only use, focus behavior, screen-reader labels, contrast, reduced motion and Lighthouse/Core Web Vitals.

Never use real customer data, real payments or unsolicited emails for QA. Keep staging isolated from production member records. See docs/RELEASE-CHECKLIST.md for the full release gate.
