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

1. In the same project directory where `admin/`, `includes/` and `database/` are located, create `velora-private/` (the project ZIP includes its protective `.htaccess`).
2. Inside it, create `database.php` by copying the shape of `config/database.example.php`; fill in the database name, user and password only in this private copy.
3. Set the folder permission to 0700 and `database.php` to 0600 where supported.
4. The directory's `.htaccess` denies all browser requests, and the project-root `.htaccess` also blocks the `/velora-private/` URL path. PHP can still read the file locally.
5. Never commit populated credentials, remove the protective `.htaccess`, or share credentials in screenshots, tickets or chat.

**Important:** this is a project-local protected directory, not an outside-of-project folder. Before entering live credentials, verify that requesting `/velora-private/database.php` in a browser returns 403 or 404 (never the PHP source or a download). If the host does not enforce the access rule, stop and do not place secrets there; use a hosting-provided secret/environment setting instead.

The application bootstrap is `includes/database.php`; it returns a singleton PDO connection with exception mode, native prepared statements and utf8mb4.

## Migrations

The phpMyAdmin installation path is supported without shell access. Import `database/schema.sql`, then `database/seed.sql`. The versioned migrations live in `database/migrations/`; the initial migration is a complete `CREATE TABLE IF NOT EXISTS` baseline matching `schema.sql`, and later numbered migrations add incremental changes.

After the baseline import, apply numbered migrations in order: `002_membership_requested_plan.sql`, `003_faq_management_permission.sql`, `004_admin_password_resets.sql`, and `005_member_accounts.sql`. The first adds the requested monthly/annual plan key, the second adds FAQ administration permission, the fourth creates the single-use administrator password-reset token table, and the fifth creates SQL member accounts plus a one-time legacy import marker. Import each migration through phpMyAdmin's SQL tab, or a hosting operator with shell access can run `php scripts/migrate.php` from CLI. The runner is CLI-only and must never be exposed over HTTP.

Never edit an already-applied migration. Add a new numbered migration and verify it on a restored staging database before production use.
 
## First Super Admin and administration login

After importing schema and seed data, use the same project-local `velora-private/` directory described above. Create `admin-setup.php` inside it with permissions 0600. The file must return this array, with a unique random secret of at least 32 characters in place of the placeholder:

```php
<?php
return [
    'setup_key' => 'REPLACE-WITH-A-UNIQUE-RANDOM-SECRET-AT-LEAST-32-CHARACTERS',
];
```

The application reads this file from `velora-private/admin-setup.php` inside the project directory. Its `.htaccess` protection blocks browser access, while PHP reads it from the filesystem. The file must not grant group/other permissions. The existing `VELORA_ADMIN_SETUP_KEY` environment variable remains supported and takes precedence when valid.

Use HTTPS to visit `/admin/setup.php`, enter the setup key, administrator email, display name and a unique password of at least 14 characters. Setup is allowed only while the admin table is empty and automatically returns HTTP 410 after the first account is created. Immediately after provisioning, delete `admin-setup.php` (or remove the environment variable). Never share the key or password in chat, Git, screenshots or public tickets.

Administrators sign in at `/admin/login.php`. Authentication uses PHP password hashing, session ID regeneration, strict/HTTP-only/SameSite cookies, a 30-minute idle timeout, database-backed session revocation, CSRF-protected logout, database-backed login throttling and server-side permission checks. The Super Admin role receives the seeded permissions. Do not create admin users manually with SQL.

The admin foundation includes login/logout, password hashing, session revocation, CSRF, throttling, audit events, role-based permissions, first-login password change and email-based password reset. Reset links use single-use SHA-256 token hashes with a 30-minute expiry; verify PHP mail delivery on staging. Optional MFA remains outstanding. Admin user/role management, last-Super-Admin safeguards, services, enquiries, destinations, cities, profiles, profile locations, public media, memberships, FAQs, page content/sections, translation catalog administration, SEO metadata, audit history and system-health screens are implemented on the remediation branch. Public first-party translation runtime and several operational workflows remain incomplete.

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

The remediation branch adds permission-gated admin screens for services, enquiries, destinations, profiles, administrators, public media, memberships, audit history and system health. Public media upload requires a writable `uploads/media/` directory and PHP GD WebP support. Private gallery media is not uploaded through this module. Admin profile records are not automatically imported from the existing public profile pages; publication requires an authorised adult-status and consent confirmation. Membership application approval is not payment activation.


Migration `003_faq_management_permission.sql` adds the FAQ management permission. Migration `004_admin_password_resets.sql` creates the administrator password-reset token table. Migration `005_member_accounts.sql` creates the SQL member-account tables and import marker. Apply all migrations in order on existing installations before opening those features.
