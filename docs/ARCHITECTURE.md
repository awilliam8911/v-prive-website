# Velora Privé — Current application architecture

**Architecture baseline:** 10 December 2026  
**Source baseline:** main after PR #24 (central PHP bootstrap), commit 713f6e9f77ff7fa5ec404f1fc84976f911c9221e.

## Deployment shape

Velora is maintained as one PHP application folder. The public route files, shared application code, database scripts, assets, documentation and the protected project-local configuration directory live in that project. The cPanel deployment does not require Node, Composer, SSH or Terminal.

The private environment file is `velora-private/.env`; only the placeholder `.env.example` belongs in Git. Private media and backup payload directories must remain outside the public document root and use restrictive account-owned permissions. This is a storage security boundary, not a second application.

## Runtime flow

```mermaid
flowchart TD
  Browser[Visitor or administrator browser] --> Routes[PHP public routes and clean Apache URLs]
  Routes --> Shared[Shared PHP application code]
  Shared --> Bootstrap[includes/bootstrap.php]
  Bootstrap --> Env[velora-private/.env]
  Shared --> PDO[includes/database.php — lazy PDO]
  PDO --> DB[(MySQL / MariaDB)]
  Routes --> PublicAssets[CSS, JavaScript, images and fonts]
  Admin[Super Admin] --> AdminPHP[Permission-gated admin modules]
  AdminPHP --> Identity[Business identity, logo, addresses and publishing]
  AdminPHP --> CMS[Homepage, pages, profiles, services, locations and translations]
  CMS --> DB
  Member[Member portal] --> MemberPHP[Separate member authentication and private gallery]
  MemberPHP --> MemberStore[Protected member data]
  MemberPHP --> DB
  Workers[cPanel scheduled PHP workers] --> Shared
  Workers --> Backups[Encrypted database and file backups]
  Backups --> PrivateStore[Private storage and optional remote replication]
```

## Public routing and content

- The public application has 88 PHP-rendered page entry files: 35 model profiles, 26 language landing routes, 10 service routes and 17 other public pages.
- Directory-style clean URLs remain canonical. Apache prefers `index.php`, redirects legacy `.html` requests, and routes CMS/localized content without requiring a frontend build.
- Exactly five HTML files remain intentionally: the 404 document, two upload-directory protection placeholders, and two historical homepage snapshots under the denied `docs/legacy/` path. They are not active public content routes.
- The content importer reads PHP source pages while preserving legacy `.html` source identifiers in existing SQL records. Existing profile media, consent and safeguarding gates remain authoritative.
- The 35 model folders are retained. The homepage VIP selection and directory catalogue remain separate curated presentation sets; publication eligibility is not inferred from a folder or a card.

See [ROUTE-MIGRATION.md](ROUTE-MIGRATION.md) for route compatibility and importer details.

## Configuration and database

- `includes/bootstrap.php` is the request/worker configuration entry point. It loads and validates the project-local environment once and returns typed core application settings.
- `includes/database.php` owns the shared PDO connection and reads configuration in this order: explicit legacy host override, project-local `.env`, then the protected legacy PHP config file.
- PDO connections are lazy; configuration bootstrap does not connect to MySQL on pages that do not need SQL.
- `database/database.sql` is the consolidated fresh-install schema/seed/migration bundle. Numbered migrations remain available for existing installations and are checksum-verified.
- Do not commit real passwords, setup secrets, MFA keys, backup encryption keys, private media or member records. The application does not expose secret values through diagnostics.

See [ENVIRONMENT.md](ENVIRONMENT.md), [DATABASE.md](DATABASE.md) and [DEPLOYMENT.md](DEPLOYMENT.md).

## Application capabilities

- Super Admin RBAC, session security, mandatory MFA policy, dual-approval workflows and audit history.
- Business identity and brand asset management, with distinct registered-office, business, correspondence and branch address records.
- CMS-managed homepage sections, page content, site chrome, themes, translations, editorial review and scheduled publishing.
- SQL-managed profiles, services, locations, directory content, enquiries, memberships and booking workflows.
- Member portal with a separate authentication boundary, private gallery grants and compatibility handling for existing file-based member data.
- Private media lifecycle controls, optional ClamAV scanning, safeguarding expiry/takedown workflows and consent-gated public profile output.
- Encrypted database/file backups, optional S3-compatible off-site replication, scheduled workers and operational audit records.
- Dynamic sitemap, environment-aware robots policy and optional same-origin SEO crawler diagnostics.

## Security and hosting boundaries

- `velora-private/.htaccess` denies HTTP access; `.env` is ignored by Git and omitted from source archives.
- Private media and backup data must be outside the public document root, owned by the cPanel account and restricted to 0700 where POSIX permissions are available. Private files use 0600.
- Existing `includes/.private/` member records are preserved in place. New installations use `velora-private/member-data/`; migration is not destructive.
- Optional integrations stay disabled until their real provider/service is configured and verified. A placeholder value is not a credential.
- The application does not claim to process payments or store card data. Membership pricing and commercial terms remain private.

## Verification status and limits

The repository CI validates PHP syntax and regression tests on PHP 8.3, 8.4, 8.5 and 8.6, checks JavaScript syntax and project data, and imports the consolidated SQL bundle into a fresh MySQL 8.0 database. These checks are repeatable code-level evidence; they do not replace cPanel staging acceptance.

The following still require owner/host inputs or a real staging verification and must not be represented as complete merely because CI passes:

- Confirm the actual cPanel PHP extensions, database grants, Apache/LiteSpeed rewrite behavior, mail delivery, cron execution and directory ownership/permissions.
- Configure and test authenticated SMTP if it is required; the current enquiry transport is PHP `mail()`.
- Configure real S3-compatible backup credentials and perform a restore drill before relying on off-site recovery.
- Enable ClamAV only if the hosting provider confirms a reachable local daemon/socket.
- Select and configure provider credentials before enabling WhatsApp/SMS, external messaging, inbound webhooks or Search Console integrations.
- Complete legal review of business/operator details, privacy notices, retention and erasure rules, consent language and third-party disclosures.
- Run browser/device, accessibility, performance and independent security testing against the actual staging deployment.

No production deployment, live database migration or cPanel file operation is implied by a successful merge.
