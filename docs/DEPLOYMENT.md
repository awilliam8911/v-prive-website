# Velora Privé — Deployment and Rollback

## Current release state

The remediation snapshot is source code, not a hosting deployment. No production deployment is authorized by this guide. GitHub Actions does not automatically deploy to HostSailor.

Deploy the reviewed `main` snapshot to **staging** first. Record the exact commit SHA uploaded and compare it with the approved GitHub commit before testing.

## Staging deployment

1. Confirm the HostSailor staging document root and PHP handler in cPanel. Back up staging files, database and protected member data; verify restoration into a separate test location.
2. Confirm PHP 8.5 or 8.6 (8.4 is an acceptable fallback) and required extensions: PDO, pdo_mysql, fileinfo, and GD with WebP support if media uploads are enabled.
3. Upload the approved snapshot to staging. Preserve hidden files, especially the root `.htaccess` and `velora-private/.htaccess`, plus existing approved media and profile assets. Do not upload repository secrets or test data.
4. Create a separate staging MySQL/MariaDB database and dedicated user. For a fresh database, select the empty database in phpMyAdmin and import **only** `database/database.sql`; it includes schema, seed data and all migrations 001–035 with checksums. Do not separately import the schema, seed or individual migrations afterward. For an existing database, never import the consolidated file: inspect `schema_migrations`, take a verified backup, and apply only pending numbered migrations individually in numeric order. Migration 001 is the baseline represented by `schema.sql`; do not reapply it to a populated database. Migration 006 is non-idempotent; do not blindly rerun it after a partial failure. This workflow uses phpMyAdmin and the authenticated migration manager and requires no Terminal or SSH.
5. **Use the project-local private directory (the approved deployment decision).** The ZIP includes `velora-private/`, its deny-all `.htaccess`, `.gitignore`, and safe example templates. In cPanel File Manager, set `velora-private` to permission **0700**. For the new environment configuration, copy `velora-private/.env.example` to `velora-private/.env`, enter staging values privately, and set `.env` to **0600**. The `.env` file remains inside the Velora project folder, not beside it. The application reads database values from `.env` when configured. As a backwards-compatible alternative during migration, copy `velora-private/database.example.php` to `velora-private/database.php`, enter the staging DB values privately, and set that file to **0600**. Do not maintain conflicting database credentials in both files. Never upload or commit populated secrets. The application refuses the local `.env` or PHP database config if the private directory or file permissions are too broad.
6. Copy `velora-private/admin-setup.example.php` to `velora-private/admin-setup.php`. Replace its placeholder with a unique random secret of at least 32 characters; set the file to **0600**. This local path is the approved default and does not require a hosting environment variable. The optional `VELORA_DB_CONFIG` and `VELORA_ADMIN_SETUP_KEY_FILE` external paths are legacy hosting-operator alternatives; new deployments should keep configuration in the project-local private folder.
7. Before entering real secrets, verify `https://staging.velorapriveag.com/velora-private/`, `/velora-private/.env`, `/velora-private/.env.example`, `/velora-private/database.php`, and `/velora-private/admin-setup.php` return **403 or 404**. Also confirm no directory listing. If any request returns content or a download, stop and do not place secrets there; check that both root and nested `.htaccess` files were uploaded and that Apache overrides are enabled.
8. Visit `/admin/setup.php` over HTTPS, create the first Super Admin, then immediately delete `velora-private/admin-setup.php`. Do not leave the one-time key on the server. The application closes setup after the first administrator.
9. Verify HTTPS, clean URLs, security headers, public routes, `/admin/login.php`, permissions and database connectivity. Confirm the approved address and all five payment methods remain unchanged and there are no public rates or numeric prices.
10. Run repository tests and the manual acceptance procedures in `docs/TESTING.md` and `docs/RELEASE-CHECKLIST.md`. Use synthetic accounts and mailboxes only; do not send real payments.
11. Verify contact, booking and membership enquiries persist in SQL and notifications arrive. Verify administrator password recovery email, member login, gallery authorization, rate limiting and permission boundaries.
12. After migrations 006–035 are applied and the database is backed up, use `/admin/import-content.php` to run the reviewed imports for profiles/photos, FAQs, SEO, services and eligible static-page HTML. For this release candidate, use **Refresh the 12 VIP profiles only** for Angel, Anna, Chloe, Ella, Emily, Emma, Jenny, Lizzy, Monica, Nicole, Nina and Tina; do not use the full profile importer as a substitute for this targeted action. Verify counts and image associations. The importer deliberately leaves these records in their existing publication/consent state (new imports are Legacy Review); public routes and VIP cards remain hidden until the required clean, verified identity, age, written-consent and public image-release evidence, numeric adult-age attribute, availability and active public photo are recorded. Use `/admin/locations.php` for the separate browser-assisted country import, retaining unverified coverage statuses. The original classic design remains the default; optional themes are controlled by the Super Admin. Configure and test private-media storage, booking operations, privacy requests, editorial publishing and scheduled jobs only after their permissions and host dependencies are reviewed. Do not fabricate profiles, ages, consent, image rights, availability, coverage, testimonials or legal identity.
13. Record commit SHA, PHP version, migration versions, test evidence, mail/DNS results and backup/restore reference. Keep staging isolated from production member records.

## Rollback

- Stop accepting staging enquiries before rollback if the database schema has changed.
- Restore the previous files and matching database as a pair from a verified backup.
- Do not roll back PHP files alone when the database schema has advanced unless the rollback plan explicitly supports it.
- Verify public routes, forms, member login and private gallery after restoration.
- Record rollback time, commit, migration level and reason.

## Production release gate

Production deployment is a separate, explicit owner decision. Do not release until staging tests pass, security findings are closed or formally accepted, legal/operator and profile-content facts are verified, backups and rollback are proven, and the owner approves the exact commit. A merged branch is not a hosting deployment.
