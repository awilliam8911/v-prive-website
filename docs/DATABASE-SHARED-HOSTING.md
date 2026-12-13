# Velora Privé database installation (cPanel / shared hosting)

## Compatibility

- PHP 8.5 or newer recommended (CI validates 8.3, 8.4, 8.5 and 8.6); do not deploy on end-of-life PHP 8.1, with PDO and `pdo_mysql` enabled. `fileinfo` is required for media validation; GD with WebP support is required for media uploads.
- MySQL 5.7+ or MariaDB 10.3+ with InnoDB and utf8mb4.
- No Docker, Redis, Node.js, Composer, shell access, or paid external service is required for the phpMyAdmin path.
- The schema uses ordinary InnoDB tables, foreign keys, indexes, prepared-statement-compatible columns and conservative SQL features.

## Create the database

1. In cPanel, open **MySQL® Databases**.
2. Create a database and a dedicated database user.
3. Grant that user **ALL PRIVILEGES** on this database only.
4. Open phpMyAdmin, select the newly created database, then use **Import**.
5. Import **only** `database/database.sql`. This is the complete fresh-install bundle: baseline schema, seed data, migrations 001–044 and their exact SHA-256 records in `schema_migrations`. Existing installations apply only pending numbered upgrades, one at a time, through `/admin/database-migrations.php`.
6. Confirm the expected tables, baseline roles, permissions, languages, payment preferences and all 44 baseline migration versions are present before applying later pending upgrades. The installer intentionally does not create or drop a database; it uses the database you selected in phpMyAdmin.

Do not import into the live database before taking a full backup. Use a separate staging database first. Never import this fresh-install bundle over an existing database.

## Configure credentials in the project-local private directory

The approved deployment decision is to use the protected `velora-private/` directory shipped inside the project. Do not create a separate `/home/CPANEL_USER/velora-private/` directory for the standard cPanel deployment.

1. Confirm the uploaded project contains `velora-private/.htaccess`, `velora-private/.gitignore`, `velora-private/database.example.php` and `velora-private/admin-setup.example.php`.
2. In cPanel File Manager, set the `velora-private` directory permission to **0700**.
3. Copy `database.example.php` to `database.php`. Enter the staging database host, database name, username and password only in `database.php`. Set its permission to **0600**.
4. The PHP bootstrap loads this file automatically when `VELORA_DB_CONFIG` is not set. It rejects local configuration when directory/file permissions are too broad.
5. Verify direct browser requests to `/velora-private/` and `/velora-private/database.php` return **403 or 404** before storing real credentials. The root and nested `.htaccess` rules both deny web access. If either URL exposes content, stop and fix Apache overrides before continuing.

An external file referenced by `VELORA_DB_CONFIG` remains an optional hosting-operator alternative, not the standard deployment path. If used, it must be an absolute path outside the document root and the file must be mode 0600.

## Migrations

**Fresh installation:** use `database/database.sql` once on a newly created, empty database. It includes the complete baseline schema, seed data and all 44 migrations (001–044) in dependency order. It registers each source migration's exact SHA-256 checksum in `schema_migrations`, so the Super Admin migration manager recognises the fresh database as fully migrated. Do not import the standalone schema, seed or migration files again after importing the bundle.

**Existing installation upgrade:** never import `database/database.sql` into an existing database. Keep using the individual immutable files in `database/migrations/`, applying only pending versions in numeric order after a verified backup and review of `schema_migrations`. The current source contains migrations 001–044. The consolidated fresh-install bundle records all 001–044; existing databases should apply only migrations not already recorded. Migration 001 is the baseline already represented by `schema.sql`; do not reapply it to a live database. Migration 006 contains non-idempotent `ALTER TABLE` statements and is blocked in both automatic runners: inspect the target columns and tables on a restored staging copy before manual recovery, and never retry it blindly after a partial failure. Migration 018 was corrected because its blog translation foreign keys used `BIGINT UNSIGNED` while `languages.id` is `SMALLINT UNSIGNED`; the corrected migration now uses matching `SMALLINT UNSIGNED` columns. If an environment already records the former migration-018 checksum (`944a0e16278e6c7b8b277bd15378e5780ce335fb03cdda5e694abec73bf9ffe2`), stop and reconcile the actual three table definitions on a restored staging copy before changing migration history. Do not replace checksums or mark a partial migration verified blindly. Use the authenticated Super Admin migration manager where supported; otherwise import one reviewed migration at a time through phpMyAdmin. DDL can implicitly commit, so a multi-statement migration is not guaranteed to roll back as a unit. Do not expose the CLI migration runner over HTTP. If migration state is partial or unclear, stop and reconcile it on a restored staging copy.

Never edit an already-applied migration. Add a new numbered migration and verify it on a restored staging database before production use.

## First Super Admin and administration login

The approved standard path is the project-local protected directory:

1. Copy `velora-private/admin-setup.example.php` to `velora-private/admin-setup.php`.
2. Replace the placeholder with a unique random secret of at least 32 characters. Never reuse a password or any key previously exposed in chat, logs, screenshots or source control.
3. Set `velora-private/admin-setup.php` to permission **0600**. The parent `velora-private/` directory must remain **0700**.
4. Verify `/velora-private/admin-setup.php` returns 403 or 404. Then visit `/admin/setup.php` over HTTPS and enter the setup key, administrator email, display name and a unique password of at least 14 characters.
5. Immediately delete `velora-private/admin-setup.php` after the first Super Admin is created. Do not leave the setup key on the server. Setup closes after the first administrator.
6. During this first-time setup request, the application automatically imports the legacy `/model/*/index.php` catalogue and links valid local gallery assets. Sign in to see the import result. The import is safe to rerun from `/admin/import-content.php` if it is interrupted or reports a partial result.

The optional `VELORA_ADMIN_SETUP_KEY_FILE` environment path is available only when a hosting operator deliberately configures an external file outside the document root. It is not required for the approved project-local deployment. `VELORA_ADMIN_SETUP_KEY` is also supported as a private environment variable.

Administrators sign in at `/admin/login.php`. Authentication uses PHP password hashing, session ID regeneration, strict/HTTP-only/SameSite cookies, a 30-minute idle timeout, database-backed session revocation, CSRF-protected logout, database-backed login throttling and server-side permission checks. Optional TOTP MFA, encrypted host-local secret storage, replay protection and one-time recovery codes are implemented; central mandatory-MFA policy and host-side key backup/recovery verification remain outstanding. See `docs/PLATFORM-OPERATIONS.md` before enabling MFA.

## Existing content and safe migration

Existing source-of-truth content is currently split across static HTML/PHP pages, profile folders under `/model/`, and JSON files under `/assets/data/` (including the locations directory). This initial database foundation does not silently import these records or switch public pages to SQL. The import must be idempotent and reviewed against source records before cutover:

- Locations: `assets/data/locations.json` (retain all ISO country records and their current status; do not mark coverage available without owner verification).
- Search catalogue: `assets/data/model-search.json`.
- Profile pages/media: `model/*/` directories and their existing assets.
- Services, FAQ, legal and editorial pages: existing HTML pages.

Use stable source keys/slugs, preserve media paths, and compare record counts before and after import. After applying migrations 006, 007 and 008, run the profile, FAQ, SEO, service and static-page import actions in /admin/import-content.php. On a fresh installation, the profile import runs automatically immediately after the first Super Admin is created; existing installations can run it from the Import legacy profiles shortcut on `/admin/profiles.php`. The FAQ importer reads the eight existing FAQ entries into the default language; the SEO importer copies existing titles, descriptions, canonical paths, robots and Open Graph fields for public routes without overwriting existing SQL records. The service importer imports ten existing service routes and snapshots their layouts; service detail routes and the services directory then read from SQL. The static-page importer stores eligible existing main-page HTML in `static_page_sources`; `/admin/static-pages.php` lets administrators edit it and restore the original source. It skips routes with forms or interactive controls. The profile importer discovers every `/model/*/index.html` route and its local lightbox photographs. The general importer preserves source HTML and original asset paths, creates every discovered legacy model record, marks it for directory inclusion, and links each usable local photo through `profile_media`. Profiles with complete, current adult, identity, written-consent, public-image-release, clean-scan, availability and media evidence are published automatically; profiles missing any required evidence remain in Legacy Review and are visible to administrators for completion. The importer is safe to rerun. The original 24 curated model cards and 26 language-category page designs remain preserved as source templates, but they are no longer served as static profile listings. `/models/` and `/language/{slug}/` are rendered from the shared SQL publication catalogue; only profiles with approved public consent, verified age/identity/image-release evidence, clean scans, an active public image and directory visibility can appear. If the catalogue/import is unavailable, the HTML renderer returns an empty 503/noindex directory rather than exposing the static source cards. The homepage VIP section is independently controlled by `profiles.is_vip` and `profiles.vip_sort_order`. Its initial selection is the twelve owner-selected profiles—Angel, Anna, Chloe, Ella, Emily, Emma, Jenny, Lizzy, Monica, Nicole, Nina and Tina—but Super Admins can subsequently add/remove profiles and reorder the section. Every card is still subject to the same publication safeguards. Migration 042 seeds the original VIP selection; new imports seed it once from the approved source list, while repeat imports preserve Super Admin changes. A separate targeted action in `/admin/import-content.php` refreshes only those twelve records and their matching galleries; it does not change VIP selection or order and does not run the full catalogue importer. Do not publish a profile unless the required age, identity, consent and publication checks have been completed by the business. Use `/admin/profiles.php` and its Photos action to add/edit/delete profiles and manage photographs. The Profiles list includes a one-click Publish action: it publishes a model only when all current publication requirements pass, otherwise it reports the remaining checklist items. No evidence or consent is fabricated or bypassed. No fictional profiles, testimonials, enquiries or customer records are seeded. Migration 009 adds the `themes.manage` permission for the Super Admin and seeds `appearance.theme=classic`; this preserves the current public design as the default. The alternate theme setting is an allowlisted presentation preference, not executable content.

## Backup and recovery

Before schema changes, use cPanel Backup Wizard or phpMyAdmin Export (SQL, structure and data). Keep backups outside the public document root. Verify a backup by restoring it into a separate staging database and checking table counts and key relationships. Do not test restoration against production. Record checksum, date and restore result in the operator's secure runbook.

## Current implementation boundary

The relational schema, baseline seed data, PDO bootstrap and 44 numbered versioned migrations are implemented. The consolidated fresh-install bundle contains the baseline and migrations 001–044 with exact checksums; existing installations apply only missing migrations through the authenticated migration manager. Contact, booking, comment and membership requests are stored in SQL; public locations and booking service/profile selectors use SQL-backed data with documented fallback behavior. Member login and account records use SQL after migration 005; an existing private `members.json` file is imported once with password hashes preserved and archived in protected storage. The new private-gallery system uses profile-specific SQL grants and external private storage, while the former shared file gallery is disabled for members; migration 039 adds a per-file reconciliation tool that imports into staff-only, pending-scan records without granting member access or deleting source files. Staging mapping, evidence review and member-specific grants remain operator tasks. Profile, service, FAQ, SEO, journal and eligible static-page renderers use SQL-backed content after their corresponding imports. A feature is not operationally accepted until its migrations, import results, permissions and public browser behavior have been verified on staging.


### Additional membership plan migration

Migration `002_membership_requested_plan.sql` adds a nullable `requested_plan_key` to retain a visitor's monthly/annual request even when the corresponding plan catalogue record has not yet been configured. It is already included and recorded by `database/database.sql` on a fresh installation. On an existing installation, apply it only if it is still pending in `schema_migrations`; do not run it separately after importing the consolidated installer.

## Current admin modules and limits

The current release candidate includes permission-gated administration for services, enquiries, destinations/cities, profiles and profile media, administrators/roles, public media, memberships, FAQs, SEO, pages/sections, navigation/site chrome, translations, editorial publishing, booking operations, privacy requests/exports, security events, private media/safeguarding, analytics, themes, audit and system health. Public image uploads require the documented PHP image extensions and writable upload storage. Private media is stored outside the document root and is only served through member-specific grants after the required clean-scan and current consent evidence. Profile import does not itself establish age, identity, consent or availability; Legacy Review records remain gated until an authorised reviewer verifies those facts. Membership application approval is not payment activation.


Migration `003_faq_management_permission.sql` adds the FAQ management permission. Migration `004_admin_password_resets.sql` creates the administrator password-reset token table. Migration `005_member_accounts.sql` creates the SQL member-account tables and import marker. Apply all migrations in order on existing installations before opening those features.
