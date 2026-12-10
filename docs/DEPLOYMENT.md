# Velora Privé — Deployment and Rollback

## Current release state

The repository snapshot is source code, not a hosting deployment. No production deployment is authorized by this guide. GitHub Actions does not automatically deploy to HostSailor.

Deploy the reviewed `main` snapshot to **staging** first. Record the exact commit SHA uploaded and compare it with the approved GitHub commit before testing.

## Staging deployment

1. Confirm the HostSailor staging document root and PHP handler in cPanel. Back up staging files, database and protected member data; verify restoration into a separate test location.
2. Confirm PHP 8.5 or 8.6 (8.4 is an acceptable fallback while security support remains active) and required extensions: PDO, pdo_mysql, fileinfo, and GD with WebP support if media uploads are enabled.
3. Upload the approved snapshot to staging. Preserve hidden files, especially the root `.htaccess` and `velora-private/.htaccess`, plus approved media and profile assets. Do not upload repository secrets or test data.
4. Create a separate staging MySQL/MariaDB database and dedicated user. For a fresh database, select the empty database in phpMyAdmin and import **only** `database/database.sql`; it includes schema, seed data and all migrations 001–035 with checksums. Do not separately import schema, seed or individual migrations afterward. For an existing database, never import the consolidated file: inspect `schema_migrations`, take a verified backup, and apply only pending numbered migrations individually in numeric order. Migration 001 is the baseline represented by `schema.sql`; do not reapply it to a populated database. Migration 006 is non-idempotent; do not blindly rerun it after a partial failure. This workflow uses phpMyAdmin and the authenticated migration manager and requires no Terminal or SSH.
5. Keep the private configuration inside the project folder. Set `velora-private/` to **0700**. Copy `velora-private/.env.example` to `velora-private/.env`, enter the staging DB values privately and set `.env` to **0600**. Alternatively, retain the existing `velora-private/database.php` configuration during a staged migration; do not maintain conflicting DB values in both places. The environment file is optional until the migration is completed.
6. Before entering real secrets, verify `/velora-private/`, `/velora-private/.env`, `/velora-private/.env.example` and `/velora-private/database.php` return **403 or 404**. If any request returns content or a download, stop and do not place secrets there; check that both root and nested `.htaccess` files were uploaded and Apache overrides are enabled.
7. If using the legacy one-time Super Admin setup file, copy `velora-private/admin-setup.example.php` to `admin-setup.php`, insert a unique random secret of at least 32 characters, set it to 0600, visit `/admin/setup.php) over HTTPS, create the first Super Admin, then immediately delete the setup file.
8. Verify HTTPS, clean URLs, security headers, public routes, `/admin/login.php`, permissions and database connectivity. Confirm the approved address and all five payment methods remain unchanged and there are no public rates or numeric prices.
9. Run repository tests and manual acceptance procedures in `docs/TESTING.md` and `docs/RELEASE-CHECKLIST.md`. Use synthetic accounts and mailboxes only; do not send real payments.
10. Verify contact, booking and membership enquiries persist in SQL and notifications arrive. Verify administrator password recovery email, member login, gallery authorization, rate limiting and permission boundaries.
11. After migrations 006–035 are applied and the database is backed up, use `/admin/import-content.php` to run the reviewed imports for profiles/photos, FAQs, SEO, services and eligible static-page HTML. For the current release candidate, use **Refresh the 12 VIP profiles only** for Angel, Anna, Chloe, Ella, Emily, Emma, Jenny, Lizzy, Monica, Nicole, Nina and Tina; do not use the full profile importer as a substitute for this targeted action. Verify counts and image associations. Imported Legacy Review records remain unpublished until required identity, age, written-consent and image-release evidence is verified. Use `/admin/locations.php` for the separate browser-assisted country import, retaining unverified coverage statuses. Do not fabricate profiles, ages, consent, image rights, availability, coverage, testimonials or legal identity.
12. Record commit SHA, PHP version, migration versions, test evidence, mail/DNS results and backup/restore reference. Keep staging isolated from production member records.

## Rollback

- Stop accepting staging enquiries before rollback if the database schema has changed.
- Restore the previous files and matching database as a pair from a verified backup.
- Do not roll back PHP files alone when the database schema has advanced unless the rollback plan explicitly supports it.
- Verify public routes, forms, member login and private gallery after restoration.
- Record rollback time, commit, migration level and reason.

## Production release gate

Production deployment is a separate, explicit owner decision. Do not release until staging tests pass, security findings are closed or formally accepted, legal/operator and profile-content facts are verified, backups and rollback are proven, and the owner approves the exact commit. A merged branch is not a hosting deployment.
