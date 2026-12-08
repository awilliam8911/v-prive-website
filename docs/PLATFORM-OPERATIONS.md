# Velora Privé — Platform operations implementation and deployment notes

This document describes the new operations work on branch `feat/complete-operations-cms-security-analytics`. It is not a statement that production deployment or host acceptance has happened.

## Database updates

After taking a database backup, apply new migrations in order:

1. `010_platform_operations.sql`
2. `011_homepage_navigation_builder.sql`
3. `012_privacy_intake_controls.sql`
4. `013_privacy_identity_audit.sql`
4. `013_privacy_identity_audit.sql`

Do not edit or rerun an already-recorded migration with a changed checksum. The existing migration runner will reject checksum drift. Migrations 010–012 are additive and use `CREATE TABLE IF NOT EXISTS` for their new structures.

## New administration areas

- `/admin/site-builder.php`: create homepage sections, set display order, publish/archive them, add primary/footer navigation items, and hide/show links.
- `/admin/platform.php?tab=calendar`: schedule a held booking slot from a stored booking enquiry, assign an eligible published/consented profile and active administrator, check overlapping profile/administrator slots, and record booking status events.
- `/admin/platform.php?tab=privacy`: process privacy requests, record identity-verification status, and prevent completion/rejection before identity is verified.
- `/admin/platform.php?tab=security`: triage security events. Repeated failed administrator sign-ins and permission denials are recorded for investigation.
- `/admin/platform.php?tab=publishing`: create default-language announcement and blog drafts, review testimonials, and approve testimonials only when consent is recorded.
- `/admin/platform.php?tab=analytics`: review operational counts and first-party page-view totals; export a privacy-minimised CSV from `/admin/report-export.php`.
- `/admin/private-media.php`: upload restricted images/PDFs to quarantine, associate gallery assets with a profile, record safeguarding evidence, and review records. Files are never placed in public uploads.
- `/privacy-request.php`: public privacy-request intake, with CSRF protection and a hashed-IP hourly submission limit.
- `/journal/` and `/journal/{slug}/`: public journal listing and article rendering for published database records.
- `/sitemap.xml`: database-aware sitemap extension that retains the existing static sitemap URLs and adds eligible published profiles, CMS pages and journal posts.

All new administration areas use server-side permissions and CSRF protection. The new permissions are granted to the Super Admin role by migration. The public runtime consumes allowlisted data endpoints and does not expose private records.

## Private media setup on HostSailor

1. Create a directory outside the website document root, for example `/home/CPANEL_USER/velora-private-media`.
2. Set its permissions to `0700`.
3. Copy `velora-private/private-storage.example.php` to `velora-private/private-storage.php` on the server only.
4. Set `private_media_path` to the actual absolute directory outside the document root.
5. Create a separate backup directory outside the document root, for example `/home/CPANEL_USER/velora-backups`, set it to `0700`, and set `backup_path` in the private config.
6. Keep `private-storage.php` at `0600`. Never upload the real configuration into GitHub.
7. Test direct web requests to both the private directory and private file path; they must not be web-accessible.

Uploads are quarantined as `pending`. This build does not contain an on-host antivirus engine. A designated reviewer must complete an independent malware scan and explicitly record its result before a file becomes downloadable. This manual process is a compensating control, not automated malware scanning.

## Database backup and restore

The database backup runner is CLI-only:

```sh
php /home/CPANEL_USER/staging.velorapriveag.com/scripts/backup.php
```

The runner creates a compressed JSONL database archive, calculates SHA-256, and stores a verified record in `backup_records`. Schedule it through cPanel Cron Jobs only after confirming PHP CLI path, storage permissions and successful test runs.

Restore is deliberately not exposed as a browser action. It requires a verified backup record and an explicit CLI confirmation:

```sh
php /home/CPANEL_USER/staging.velorapriveag.com/scripts/restore.php --backup-id=BACKUP_RECORD_ID --confirm=RESTORE
```

The restore runner verifies the archive checksum and creates a pre-restore database snapshot before replacing database table contents. Test restoration on a separate staging database before any production recovery. This runner currently backs up/restores database records only; public and private file archives, encryption at rest, off-site replication, retention scheduling and automated restore rehearsal remain outstanding acceptance work.

## Important current limitations — do not treat as complete

This branch materially advances the requested platform, but the following are still partial or require another implementation pass before the full blueprint can be certified:

- Homepage builder currently supports ordered section creation and publication state, not drag-and-drop, rich block editing, visual preview, page-version comparison or per-locale section editing. The original homepage remains intact.
- Navigation/footer supports adding and hiding links; full edit/reorder/recursive menu authoring and mobile-specific previews remain incomplete.
- Booking operations provide slot creation, overlap checks, assignment and status events. Full calendar UI, rescheduling, automated reminders, outbound communication delivery, conflict rules across all resources and booking history UI remain incomplete.
- Private gallery assets are staff-only and securely downloadable after manual scan approval. Member-specific authorization, gallery sharing links, malware scanner integration, document expiry automation and automated emergency takedown are not complete.
- Translation runtime supports reviewed keys marked with `data-i18n`, a language selector, translated homepage/announcement/blog content and default-language fallback. Existing static site copy is not yet fully tagged/translated; translated route coverage, complete hreflang, localized navigation and full localized SEO remain incomplete.
- Blog and announcements can be drafted; full editorial editing, category/tag workflow, scheduled publishing execution, article revision comparison and translation editing remain incomplete.
- Testimonials are consent-gated for approval; consent-document capture, public withdrawal intake and proof retention policy need a complete legal workflow.
- Privacy request intake and administrative status/identity review exist; secure identity verification, data export/erasure execution, legal deadline automation, policy versioning and retention schedules remain outstanding.
- Security event triage and login-threshold monitoring exist; MFA enrollment/challenge/recovery, anomaly detection coverage, malware scanning, incident playbooks and independent penetration testing remain outstanding.
- Analytics currently counts first-party page views and basic operational events; full funnels, attribution, cohorting, consent-aware analytics controls, scheduled report delivery and file exports beyond CSV are incomplete.
- Backup/restore covers database records only. File backup, encryption, off-site storage, retention policy and restore rehearsal are still required.
- All new routes require staging verification on HostSailor PHP/MySQL, including permissions, SQL migrations, file permissions, upload limits, cron availability, email delivery and mobile/accessibility behavior.

## Release safety

Deploy to staging first. Back up the existing database and files, apply migrations, configure private storage, import existing approved content, then test all permissions with separate Super Admin and restricted accounts. Never use real payment details or real identity documents for test runs. Production deployment requires a separate explicit approval.
