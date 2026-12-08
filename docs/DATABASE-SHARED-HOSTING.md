# Velora Privé database installation (cPanel / shared hosting)

## Compatibility

- PHP 8.4 or newer recommended (CI validates 8.4 and 8.5), with PDO and `pdo_mysql` enabled. `fileinfo` is required for media validation; GD with WebP support is required for media uploads.
- MySQL 5.7+ or MariaDB 10.3+ with InnoDB and utf8mb4.
- No Docker, Redis, Node.js, Composer, shell access, or paid external service is required for the phpMyAdmin path.
- The schema uses ordinary InnoDB tables, foreign keys, indexes, prepared-statement-compatible columns and conservative SQL features.

## Create the database

1. In cPanel, open **MySQL® Databases**.
2. Create a database and a dedicated database user.
3. Grant that user **ALL PRIVILEGES** on this database only.
4. Open phpMyAdmin, select the newly created database, then use **Import**.
5. Import `database/schema.sql`, followed by `database/seed.sql`.
6. Confirm the tables and baseline roles, permissions, languages and five payment preferences are present.

Do not import into the live database before taking a full backup. Use a separate staging database first.

## Configure credentials privately

**Preferred: store the database configuration outside the website document root.**

1. Create a private directory outside the staging document root, for example `/home/CPANEL_USER/velora-private/`.
2. Copy `config/database.example.php` to `/home/CPANEL_USER/velora-private/database.php` and enter the staging database name, user and password only in that file.
3. Set the directory to 0700 and the PHP file to 0600 where supported.
4. Configure the PHP environment variable `VELORA_DB_CONFIG` with the absolute path to that file. Do not put database credentials in source control, a public page, or a screenshot.
5. Verify the configured path resolves outside the document root. The application rejects an external-config path that resolves inside the document root.

**Compatibility fallback:** if `VELORA_DB_CONFIG` is not set, the application still supports `velora-private/database.php` inside the project, protected by the shipped `.htaccess` files and restrictive permissions. This fallback is less desirable than a file outside the document root. Verify its URL returns 403 or 404 before using it.

The application bootstrap is `includes/database.php`; it returns a singleton PDO connection with exception mode, native prepared statements and utf8mb4.

## Migrations

The phpMyAdmin installation path is supported without shell access. Import `database/schema.sql`, then `database/seed.sql`. The versioned migrations live in `database/migrations/`; the initial migration is a complete `CREATE TABLE IF NOT EXISTS` baseline matching `schema.sql`, and later numbered migrations add incremental changes.

After the baseline import, apply numbered migrations in order: `002_membership_requested_plan.sql`, `003_faq_management_permission.sql`, `004_admin_password_resets.sql`, and `005_member_accounts.sql`. The first adds the requested monthly/annual plan key, the second adds FAQ administration permission, the fourth creates the single-use administrator password-reset token table, and the fifth creates SQL member accounts plus a one-time legacy import marker. Import each migration through phpMyAdmin's SQL tab, or a hosting operator with shell access can run `php scripts/migrate.php` from CLI. The runner is CLI-only and must never be exposed over HTTP.

Never edit an already-applied migration. Add a new numbered migration and verify it on a restored staging database before production use.
 
## First Super Admin and administration login

After importing schema and seed data, use a one-time setup secret. **Preferred:** create a PHP file outside the website document root, for example `/home/CPANEL_USER/velora-private/admin-setup.php`, set permissions to 0600, and configure `VELORA_ADMIN_SETUP_KEY_FILE` with its absolute path. The file must return this array, with a unique random secret of at least 32 characters in place of the placeholder:

```php
<?php
return [
    'setup_key' => 'REPLACE-WITH-A-UNIQUE-RANDOM-SECRET-AT-LEAST-32-CHARACTERS',
];
```

The application reads the external file through `VELORA_ADMIN_SETUP_KEY_FILE` and rejects a configured path that resolves inside the website document root. Alternatively, set `VELORA_ADMIN_SETUP_KEY` directly in the hosting environment; that direct secret takes precedence. For backward compatibility, the project-local `velora-private/admin-setup.php` file remains supported when neither environment variable is set.

Use HTTPS to visit `/admin/setup.php`, enter the setup key, administrator email, display name and a unique password of at least 14 characters. Setup is allowed only while the admin table is empty and automatically returns HTTP 410 after the first account is created. Immediately after provisioning, delete `admin-setup.php` (or remove the environment variable). Never share the key or password in chat, Git, screenshots or public tickets.

Administrators sign in at `/admin/login.php`. Authentication uses PHP password hashing, session ID regeneration, strict/HTTP-only/SameSite cookies, a 30-minute idle timeout, database-backed session revocation, CSRF-protected logout, database-backed login throttling and server-side permission checks. The Super Admin role receives the seeded permissions. Do not create admin users manually with SQL.

The admin foundation includes login/logout, password hashing, session revocation, CSRF, throttling, audit events, role-based permissions, first-login password change and email-based password reset. Reset links use single-use SHA-256 token hashes with a 30-minute expiry; verify PHP mail delivery on staging. Optional MFA remains outstanding. Admin user/role management, last-Super-Admin safeguards, services, enquiries, destinations, cities, profiles, profile locations, public media, memberships, FAQs, page content/sections, translation catalog administration, SEO metadata, audit history and system-health screens are implemented in the current `main` source. Public first-party translation runtime and several operational workflows remain incomplete.

## Existing content and safe migration

Existing source-of-truth content is currently split across static HTML/PHP pages, profile folders under `/model/`, and JSON files under `/assets/data/` (including the locations directory). This initial database foundation does not silently import these records or switch public pages to SQL. The import must be idempotent and reviewed against source records before cutover:

- Locations: `assets/data/locations.json` (retain all ISO country records and their current status; do not mark coverage available without owner verification).
- Search catalogue: `assets/data/model-search.json`.
- Profile pages/media: `model/*/` directories and their existing assets.
- Services, FAQ, legal and editorial pages: existing HTML pages.

Use stable source keys/slugs, preserve media paths, and compare record counts before and after import. No fictional profiles, testimonials, enquiries or customer records are seeded.

## Backup and recovery

Before schema changes, use cPanel Backup Wizard or phpMyAdmin Export (SQL, structure and data). Keep backups outside the public document root. Verify a backup by restoring it into a separate staging database and checking table counts and key relationships. Do not test restoration against production. Record checksum, date and restore result in the operator's secure runbook.

## Current implementation boundary

The relational schema, baseline seed data, PDO bootstrap and migration runner are implemented. Contact, booking, comment and membership requests are stored in SQL; public locations and booking service/profile selectors have partial SQL integration. Member login and account setup now use SQL after migration 005; an existing private members.json file is imported once with password hashes preserved, then archived as members.json.imported. The private gallery and login-attempt limiter remain filesystem-backed, and most profile/service detail pages remain static. Do not describe every site feature as fully database-powered until the remaining integrations and their security/browser tests are complete.


### Additional membership plan migration

After importing the baseline schema and seed, run the migration runner again to apply all pending migrations, including `002_membership_requested_plan.sql`. This adds a nullable `requested_plan_key` to retain a visitor's monthly/annual request even when the corresponding plan catalogue record has not yet been configured. The migration checks the column first and is safe to rerun.

## Current admin modules and limits

The current `main` source includes permission-gated admin screens for services, enquiries, destinations, profiles, administrators, public media, memberships, audit history and system health. Public media upload requires a writable `uploads/media/` directory and PHP GD WebP support. Private gallery media is not uploaded through this module. Admin profile records are not automatically imported from the existing public profile pages; publication requires an authorised adult-status and consent confirmation. Membership application approval is not payment activation.


Migration `003_faq_management_permission.sql` adds the FAQ management permission. Migration `004_admin_password_resets.sql` creates the administrator password-reset token table. Migration `005_member_accounts.sql` creates the SQL member-account tables and import marker. Apply all migrations in order on existing installations before opening those features.
