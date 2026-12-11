# Velora Privé — Deployment and Rollback

## Current release state

The remediation snapshot is source code, not a hosting deployment. No production deployment is authorized by this guide. GitHub Actions does not automatically deploy to HostSailor.

Deploy the reviewed `main` snapshot to **staging** first. Record the exact commit SHA uploaded and compare it with the approved GitHub commit before testing.

## Verified source ZIP artifact

After a successful push to main, the Project checks workflow packages the tracked source tree from that exact commit and publishes a short-lived GitHub Actions artifact named `velora-prive-deployment-<commit-sha>`. Download it from the successful Project checks run under the Actions **Artifacts** section. The artifact is retained for 14 days.

The ZIP contains tracked application files and safe private-configuration templates only. It does not contain a populated .env, server-side database credentials, live member records, private gallery files, encryption keys or untracked cPanel uploads. It is a source deployment package, not a backup of the existing site and not authorization to deploy to production. Preserve the live private configuration and data during staging upload.

## Staging deployment

1. Confirm the HostSailor staging document root and PHP handler in cPanel. Back up staging files, database and protected member data; verify restoration into a separate test location.
2. Confirm PHP 8.5 or 8.6 (8.4 is an acceptable fallback) and required extensions: PDO, pdo_mysql, fileinfo, and GD with WebP support if media uploads are enabled.
3. Upload the approved snapshot to staging. Preserve hidden files, especially the root `.htaccess` and `velora-private/.htaccess`, plus existing approved media and profile assets. Do not upload repository secrets or test data.
4. Create a separate staging MySQL/MariaDB database and dedicated user. For a fresh database, select the empty database in phpMyAdmin and import **only** `database/database.sql`; it includes schema, seed data and all migrations 001–035 with checksums. Do not separately import the schema, seed or individual migrations afterward. For an existing database, never import the consolidated file: inspect `schema_migrations`, take a verified backup, and apply only pending numbered migrations individually in numeric order. Migration 001 is the baseline represented by `schema.sql`; do not reapply it to a populated database. Migration 006 is non-idempotent; do not blindly rerun it after a partial failure. This workflow uses phpMyAdmin and the authenticated migration manager and requires no Terminal or SSH.
5. **Use the project-local private directory (the approved deployment decision).** The ZIP includes `velora-private/`, its deny-all `.htaccess`, `.gitignore`, and safe example templates. In cPanel File Manager, set `velora-private` to permission **0700**. Copy `velora-private/.env.example` to `velora-private/.env`, enter the staging values privately, and set `.env` to **0600**. Keep this file inside the Velora project folder, not beside it. Set `VELORA_APP_ENV=staging`, `VELORA_APP_URL=https://staging.velorapriveag.com`, the staging database credentials, and absolute private-media and backup paths outside the public document root. The example leaves optional S3, ClamAV, SEO crawler, MFA, and one-time setup keys blank until you deliberately configure them. The current enquiry email transport is PHP `mail()`; `VELORA_MAIL_RECIPIENT` and `VELORA_MAIL_SENDER` control its addresses. Actual media and backup data directories must be owned by the cPanel account and use **0700** permissions. The application refuses a local `.env` or legacy PHP config file when private permissions are too broad.
6. Put a unique random secret of at least 32 characters in `VELORA_ADMIN_SETUP_KEY` inside `.env`. If the separate member portal needs first-admin setup, set a different random value in `VELORA_SETUP_KEY`. Keep both secrets private and use HTTPS for setup. The optional `VELORA_DB_CONFIG`, `VELORA_ADMIN_SETUP_KEY_FILE` and `VELORA_MFA_KEY_FILE` external paths are legacy hosting-operator alternatives; new deployments should keep configuration in the project-local private folder.
7. Before entering real secrets, verify `https://staging.velorapriveag.com/velora-private/`, `/velora-private/.env`, `/velora-private/.env.example`, `/velora-private/database.php`, `/velora-private/admin-setup.php`, and `/velora-private/backup-remote.php` return **403 or 404**. Also confirm no directory listing. If any request returns content or a download, stop and do not place secrets there; check that both root and nested `.htaccess` files were uploaded and that Apache overrides are enabled.

### HTTPS behind a reverse proxy

The application trusts the web server's direct `HTTPS` flag. It does **not** trust `X-Forwarded-Proto` from arbitrary clients. If HostSailor terminates TLS at a reverse proxy and PHP receives plain HTTP from that proxy, set `VELORA_TRUSTED_PROXY_IPS` in `velora-private/.env` to the exact source IP address(es) of the proxy as seen in `REMOTE_ADDR`, comma-separated. The helper accepts exact IPv4/IPv6 addresses only; CIDR ranges and hostnames are rejected. Leave it blank when PHP receives the original HTTPS connection or when the proxy source IP cannot be verified. Never add visitor IPs or broad network ranges. Test that trusted proxy requests with `X-Forwarded-Proto: https` receive Secure cookies and that the same header from an untrusted source is ignored.

### Protected profile photographs

The release includes direct-access denial rules and nested `.htaccess` files for the legacy profile-photo directories `/assets/uploads/2025/01/` and `/assets/uploads/2026/`, plus the new `/uploads/profile-media/` directory. Confirm cPanel extracted the root and nested hidden `.htaccess` files. Public profile images are delivered through `/profile-media.php?slug=<profile-slug>&id=<media-id>`, which rechecks publication, consent, adult-age, safeguarding evidence, withdrawal and media status on every request.

After signing into Super Admin on staging, open a profile's **Photographs** manager. If it reports legacy images in `/uploads/media/`, follow the protected-storage migration link and process batches until the remaining count is zero. The migration re-encodes images, preserves shared editorial assets, and updates only profile media associations. Do not delete the original `assets/uploads` source folders: they remain as rollback/import material but are blocked from direct HTTP access.

Staging acceptance must verify that an approved profile image URL returns an image, an unpublished or withdrawn profile image returns 404, and a direct legacy path such as `/assets/uploads/2026/<file>` returns 403. The homepage VIP section should hydrate only after the public profile API succeeds; its HTML source uses neutral placeholders rather than direct photo URLs.
8. Visit `/admin/setup.php` over HTTPS, create the first Super Admin, then remove `VELORA_ADMIN_SETUP_KEY` from `.env` immediately. If you used the legacy `admin-setup.php` fallback, delete that file too. The application closes setup after the first administrator. If you initialized the separate member portal, create its first administrator through `/member-setup.php` and then remove `VELORA_SETUP_KEY` from `.env`.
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
