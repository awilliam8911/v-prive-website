# Velora Privé — Platform operations implementation and deployment notes

This document describes the repository's administration, publishing, privacy and recovery controls. It is not a statement that production deployment, database migrations or HostSailor acceptance have happened.

## Database updates

After taking a database backup, apply new migrations in order:

1. `010_platform_operations.sql`
2. `011_homepage_navigation_builder.sql`
3. `012_privacy_intake_controls.sql`
4. `013_privacy_identity_audit.sql`
5. `014_member_private_gallery_access.sql`
6. `015_site_chrome_management.sql`
7. `016_translation_workflow.sql`
8. `017_privacy_export_audit.sql`
9. `018_blog_taxonomy_revisions.sql`
10. `019_blog_draft_publication_safety.sql`
11. `020_admin_totp_replay_protection.sql`
12. `021_webhook_delivery_outbox.sql`
13. `022_remote_backup_storage.sql`
14. `023_remote_backup_retry_schedule.sql`
15. `024_private_media_scan_audit.sql`
16. `025_booking_capacity_resources.sql`
17. `026_seo_crawl_diagnostics.sql`
18. `027_mandatory_admin_mfa_policy.sql`
19. `028_dual_approval_workflow.sql`
20. `029_localized_page_routes.sql`
21. `030_editorial_review_workflow.sql`
22. `031_admin_dashboard_preferences.sql`
23. `032_static_page_translations.sql`
24. `033_announcement_review_workflow.sql`
25. `034_data_retention_policies.sql`
26. `035_business_identity_management.sql`
27. `036_profile_badges.sql`
28. `037_homepage_translation_workflow.sql`
29. `038_navigation_locations.sql`
30. `039_legacy_gallery_reconciliation.sql`
31. `040_csp_report_only.sql`
32. `041_preserve_published_homepage_translations.sql`
33. `042_separate_homepage_vip_curation.sql`
34. `043_complete_global_country_directory.sql`
35. `044_combined_model_evidence_upload.sql`

The repository currently contains 44 numbered migrations. For a fresh empty database, import `database/database.sql` once; it is the consolidated fresh-install bundle containing the baseline, seed data and migrations 001–044. For existing databases, apply only pending upgrades through the authenticated migration manager. Never import it over a populated database. For an existing cPanel installation without Terminal, take a verified backup, inspect `schema_migrations` in phpMyAdmin and use `/admin/database-migrations.php` after signing in as Super Admin and enabling authenticator MFA. Apply only verified pending migrations, one at a time. If a migration was already executed through phpMyAdmin, inspect every resulting object and use **Mark manually verified** to record its exact checksum. Migration 006 is blocked in both automatic runners because it contains non-idempotent ALTER TABLE statements. Do not edit or rerun an already-recorded migration with a changed checksum. The migration runner checks each file's SHA-256. Never blindly rerun migration 006; resolve partial installations from a backup and the recorded schema state first.

## New administration areas

- `/admin/site-builder.php`: create and edit homepage sections, open a real public-renderer preview with direct on-page text/card editing and revision-save synchronization, configure validated visual layout JSON (standard/wide/split/banner/card-grid layouts, alignment, theme, background, image and up to eight cards), set display order and publication state, add/edit/reparent/reorder/hide/show/delete primary/footer links, and create nested menus with cycle/dependency safeguards.
- `/admin/control-centre.php`: grouped workspace navigation, permission-filtered cross-module search, operational notification counts and configurable dashboard widgets.
- `/admin/page-management.php`: unified CMS page lifecycle, duplication with translations/sections, authenticated rendered draft previews and revision history. `/admin/static-page-localizations.php` stores sanitized per-language imported-static-page content with independent MFA review and separate publisher release.
- `/admin/site-chrome.php`: edit structured header/footer drafts, logo path and accessible brand name, enquiry CTA, sticky/transparent behavior, verified optional contact/social links, responsive draft preview; the exact published address is fixed and cannot be hidden or edited; publish separately, inspect revision history and restore a prior snapshot to draft. The exact current address and five payment methods are preserved. Search, language selector and newsletter remain disabled until their full backend workflows exist.
- `/admin/calendar.php`: timezone-aware monthly booking calendar; `/admin/platform.php?tab=calendar`: schedule a held slot from a stored booking enquiry, assign an eligible published/consented profile and active administrator, check overlapping profile/administrator slots, record status events, private CRM notes and manual reminders.
- `/admin/platform.php?tab=privacy`: process privacy requests, record identity-verification and decision/delivery notes, prevent completion/rejection before identity is verified, and require verified exports for access/portability completion. `/admin/retention.php` configures owner-approved retention windows for analytics events, hashed login-attempt records, completed/dead webhook payloads and processed scheduler jobs. All policies default disabled; the CLI worker uses a fixed dataset allowlist and bounded batches. Sensitive privacy, audit, security and safeguarding records are excluded. `/admin/privacy-export.php` streams a scoped JSON export only after identity verification and records SHA-256, record counts, actor and event history. Erasure completion remains blocked pending a separately reviewed erasure execution workflow.
- `/admin/platform.php?tab=security`: triage security events. Repeated failed administrator sign-ins and permission denials are recorded for investigation.
- `/admin/editorial.php`: create/edit journal article drafts and announcement content in enabled languages, maintain SEO fields; direct journal and announcement publication is disabled.
- `/admin/editorial-review.php`: submit exact article revisions for independent review, approve or request changes, then separately publish immediately or schedule an approved revision.
- `/admin/announcement-review.php`: submit exact announcement revisions for MFA-enrolled independent review and release by a third, separate publisher. Approval is SHA-256 bound to content, locale, placement and UTC schedule. Legacy direct publish controls and unapproved announcement scheduler jobs fail closed. Reviewers cannot approve their own submissions; edits and lifecycle changes withdraw stale approvals.
- `/admin/page-sections.php`: create ordered headings, paragraphs, lists, buttons, validated local images, callouts, quotations, two-column layouts and responsive card grids (up to eight cards). Public endpoint validation and DOM text-node rendering protect content output.
- `/admin/platform.php?tab=publishing` retains consent-gated testimonial review and links to the independent announcement and journal review queues. Direct publish status controls are intentionally removed.
- `/admin/platform.php?tab=analytics`: review operational counts and first-party page-view totals; export a privacy-minimised CSV from `/admin/report-export.php`. `/admin/retention.php` configures optional retention periods for anonymous analytics, hashed login-attempt records, completed/dead webhook deliveries and processed scheduler jobs. Policies are disabled by default; enable only after owner/legal review. The CLI worker `scripts/cleanup-retention.php` uses an allowlist and bounded batches; it excludes privacy requests, audit/security events and safeguarding records.
- `/admin/private-media.php`: upload restricted images/PDFs to quarantine, associate gallery assets with a profile, record safeguarding evidence, approve member-gallery visibility and grant/revoke profile-specific member access. Files are never placed in public uploads. The member area only serves clean images when the member grant is active and a current verified consent record explicitly names the private/member gallery scope. Public profile routes and homepage VIP cards additionally require current clean/verified identity, age, written-consent and image-release evidence; the written-consent and image-release scope must explicitly name “public profile”, “public website” or “VIP homepage”. Legacy Review imports remain hidden until all publication checks are completed.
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

Uploads are quarantined as `pending`. An optional CLI worker integrates with a host-provided ClamAV daemon through a Unix socket or loopback TCP only (`scripts/scan-private-media.php`). Copy `velora-private/malware-scan.example.php` to `malware-scan.php`, configure the socket/loopback port, and schedule the worker through cPanel Cron Jobs only if HostSailor supplies ClamAV. Scanner errors are recorded as unavailable and never treated as clean. If ClamAV is unavailable, the manual independent-scan evidence workflow remains required.

## Database backup and restore

The database and file backup runners are CLI-only. A cPanel account does not need Terminal or SSH to schedule them: use the **Cron Jobs** screen in cPanel to enter the command, after the hosting provider confirms the correct PHP CLI binary path and the private backup directory is configured. File archives require the PHP `ZipArchive` extension and include project files plus the external private-media directory; private database/storage configuration files are deliberately excluded. If Cron Jobs or a PHP CLI binary is unavailable, use cPanel Backup Wizard and phpMyAdmin Export for manual backups instead.

Database backup:

```sh
php /home/CPANEL_USER/staging.velorapriveag.com/scripts/backup.php
```

The runner creates a compressed JSONL database archive, calculates SHA-256, and stores a verified record in `backup_records`. Schedule it through cPanel Cron Jobs only after confirming PHP CLI path, storage permissions and successful test runs.

Restore is deliberately not exposed as a browser action. It requires a verified backup record and an explicit CLI confirmation:

```sh
php /home/CPANEL_USER/staging.velorapriveag.com/scripts/restore.php --backup-id=BACKUP_RECORD_ID --confirm=RESTORE
```

The database restore runner verifies the archive checksum and creates a pre-restore database snapshot before replacing database table contents. Test restoration on a separate staging database before any production recovery.

File backup:

```sh
php /home/CPANEL_USER/staging.velorapriveag.com/scripts/backup-files.php
```

File restore is a CLI-only merge operation and preserves server-only private configuration:

```sh
php /home/CPANEL_USER/staging.velorapriveag.com/scripts/restore-files.php --backup-id=FILE_BACKUP_RECORD_ID --confirm=RESTORE-FILES
```

File restore validates the archive checksum and rejects path traversal and symbolic links. It creates a pre-restore file snapshot and merges archived files into the installation; it does not delete files created after the archive. Database and file archives are encrypted at rest with libsodium secretstream. Optional S3-compatible off-site replication uses AWS Signature Version 4, HTTPS with pinned public DNS, client-side encryption and bounded retry scheduling. Configure `velora-private/backup-remote.example.php` as `backup-remote.php` with provider credentials stored only in the private directory, then schedule `scripts/sync-remote-backups.php`. Back up `backup-encryption.key` separately and verify remote retention/lifecycle in the provider console. Review restored code, permissions, `.htaccess` and private-media access before reopening traffic; provider-side restore rehearsal remains an owner/host acceptance task.

## Scheduled publishing

The CLI worker at `scripts/publish-scheduled.php` processes approved due jobs in `scheduled_content`. In cPanel **Cron Jobs** (no Terminal/SSH required), configure the command to run once per minute after the hosting provider confirms the PHP CLI path:

```sh
php /home/CPANEL_USER/staging.velorapriveag.com/scripts/publish-scheduled.php
```

The worker publishes scheduled journal posts, announcements and CMS pages; failed jobs are marked for review. It does not send email notifications.

## Important current limitations — do not treat as complete

This branch materially advances the requested platform, but the following are still partial or require another implementation pass before the full blueprint can be certified:

- Homepage builder now supports typed section records, creation/editing, drag-and-drop ordering, keyboard-accessible move controls, UTC start/end publication windows, revision snapshots and comparison of the two latest saved revisions. The public endpoint evaluates publication windows in UTC. Locale-dependent public configuration, announcement and translation responses are no-store and vary by Cookie to prevent cross-visitor language cache contamination; announcement schedules are stored/evaluated in UTC. An authenticated, non-cacheable preview endpoint now renders draft and published homepage sections on the actual homepage for authorized Super Admins; the public endpoint remains published-only. Still incomplete: richer block-specific content/rendering and scheduled section notifications. Per-locale section translation now has a draft/review/publish workflow. The original homepage remains intact unless an administrator publishes eligible blocks.
- Header/footer management has draft/publish separation, revision snapshots, rollback-to-draft and a responsive identity/contact preview. Primary/footer menu items support add/edit/reparent/reorder/hide/show and safe leaf deletion; the public header renders an accessible responsive menu and footer. Remaining gaps include a full visual preview of every public route and per-locale chrome content. Migration 038 adds an independently editable mobile primary menu, header utility menu and four footer columns.
- Booking operations provide timezone-aware month/week/day calendar views, slot creation, overlap checks, assignment, conflict-checked rescheduling/reassignment, status events, private notes and a per-booking activity/communication/reminder history. A CLI email reminder worker rechecks current booking confirmation, consent and start time before delivery; it requires a tested cPanel cron job and host mail transport. Service-level concurrency, buffer windows, assignable staff/room/vehicle/equipment resources and global/resource blackout windows are now enforced in the booking calendar transaction and serialized calendar lock. Signed outbound webhooks can deliver booking schedule, reschedule and status events through a cPanel Cron worker. Provider-specific WhatsApp/SMS, inbound provider webhooks and integrated external-channel history still require provider selection and credentials.
- Private gallery assets can be explicitly released to individually authorized member accounts, but only after a clean manual or configured ClamAV scan, confirmed profile consent and a current verified safeguarding record whose scope explicitly names the private/member gallery. Optional ClamAV scanning is implemented when the host supplies a daemon; scan failures remain unavailable and require retry/manual review. The daily safeguarding worker expires evidence and member grants using recorded expiry/review dates. Verifying a withdrawal record triggers non-destructive takedown across public profile, directory/VIP, sitemap, booking assignment and member gallery paths. Migration 039 and the Super Admin Legacy Gallery Reconciliation page now import old shared-gallery files one at a time into re-encoded, staff-only, pending-scan drafts, preserving originals and creating no member grants. Remaining operator work is file-to-profile ownership mapping, review/scan, evidence scope validation and explicit per-member grants; no public share-link feature is claimed.
- Translation keys have draft/review/approved/published states, revision snapshots and Super Admin-only publishing permission. Public translation lookups return published entries only; the language selector remains disabled until route coverage is reviewed. The runtime supports `data-i18n` keys, translated homepage/announcement/blog content and default-language fallback. Localized CMS page routes and section translations have per-language slugs, workflow states and published sitemap alternates. Migration 037 adds independent MFA review/publication for homepage section translations; migration 041 preserves the last published translation snapshot while a replacement draft is edited. Navigation locations now include desktop/mobile primary, secondary header and four footer columns. Existing static site copy is not fully tagged/translated; human-reviewed coverage and reciprocal hreflang on every dynamic route remain release tasks.
- Journal articles and announcements have a multilingual editor and CLI scheduler. Category/tag taxonomy supports localized create/edit/archive, journal revisions are stored as draft/scheduled/published snapshots, draft edits do not replace public content, rollback creates a new draft, and scheduled publication applies the saved snapshot transactionally. Visual revision diffs, media-led editorial layouts, full author/reviewer approval stages and scheduled notification delivery remain incomplete.
- Testimonials are consent-gated for approval; consent-document capture, public withdrawal intake and proof retention policy need a complete legal workflow.
- Privacy request intake and administrative status/identity review exist; the identity check is a staff-recorded verification method/reference, not an integrated identity-verification provider. Automated erasure execution, legal deadline automation, policy versioning and retention schedules remain outstanding. Access/portability export generation and audit are implemented; the administrator must securely deliver the file to the verified requester outside the admin session.
- Optional administrator TOTP MFA has encrypted seed storage, a password-then-code challenge, replay-resistant single-use TOTP counters, single-use recovery codes, recovery rotation and self-service disable. Enabling MFA requires current-password reauthentication; recovery-code use is audited. Its encryption key is generated host-locally under the restricted `velora-private/` directory (or a private `VELORA_MFA_KEY_FILE` path); the directory must be 0700 and the key file 0600. Back up `velora-private/admin-mfa.key` separately to encrypted offline storage and restore that exact key before restoring a database backup. Never commit or include the key in a release ZIP. Central mandatory-MFA policy is configurable but disabled by default to avoid locking out administrators before enrollment. Broader anomaly detection, malware scanning, incident playbooks and independent penetration testing remain outstanding.
- Homepage VIP curation: migration 042 separates `is_vip` and `vip_sort_order` from generic directory-featured ordering. Super Admin profile editing controls VIP membership and order independently; public cards still come only from the publication-gated SQL catalogue. The initial importer seeds the twelve legacy VIP selections once and subsequent imports do not overwrite owner curation; the Super Admin can later expand or reduce the selection.
- CSP diagnostics: a bounded report-only receiver and Super Admin report viewer are available. It stores minimized paths/directives and keyed hashes, not raw client IPs or user-agent strings. The report hash key and 30-day retention policy are owner-configured; retention remains disabled by default. Strict enforcing CSP is deliberately not enabled until reports are reviewed and browser compatibility is proven.
- Analytics is opt-in and privacy-minimised, with allowlisted first-party events, booking/membership/contact form funnels and conversion ratios, route counts and CSV export. Attribution, retention cohorts, scheduled report delivery and richer configurable analytics dashboards remain incomplete.
- Backup/restore covers database records and project/private-media files through CLI runners, with libsodium secretstream encryption at rest and optional S3-compatible SigV4 off-site replication plus bounded retries. Owner-configured remote bucket credentials/lifecycle, retention policy and witnessed restore rehearsal remain required.
- All new routes require staging verification on HostSailor PHP/MySQL, including permissions, SQL migrations, file permissions, upload limits, cron availability, email delivery and mobile/accessibility behavior.

## Release safety

Deploy to staging first. Back up the existing database and files, apply migrations, configure private storage, import existing approved content, then test all permissions with separate Super Admin and restricted accounts. Never use real payment details or real identity documents for test runs. Production deployment requires a separate explicit approval.


## Booking reminder delivery

The CRM can schedule either a manual reminder task or an email reminder. Email reminders are accepted only for confirmed bookings with a valid customer email and recorded enquiry privacy consent. The CLI worker rechecks confirmation and consent under row locks immediately before sending, excludes private location notes and pricing, logs successful outbound messages and records failed/cancelled jobs.

Configure a cPanel Cron Job after testing the host mail transport:

```sh
php /home/CPANEL_USER/staging.velorapriveag.com/scripts/send-booking-reminders.php
```

Run it every minute. The worker is protected by a database advisory lock and processes at most 25 due messages per run. Confirm the configured sender and reply-to mailboxes in `includes/contact-config.php`, SPF/DKIM alignment and delivery to a controlled test mailbox before enabling customer reminders. The worker does not send reminders for held, cancelled or otherwise unconfirmed bookings.


## Signed webhook integrations (migration 021)

The provider-neutral webhook outbox supports event delivery to owner-configured HTTPS receivers without committing provider credentials to source control.

1. Apply `021_webhook_delivery_outbox.sql` after migrations 001–020.
2. Confirm PHP `sodium` and `curl` extensions are available.
3. Open `/admin/integrations.php` as a Super Admin with `integrations.manage`.
4. Add a public HTTPS receiver, a random signing secret of at least 32 characters and event keys such as `booking.scheduled`, `booking.rescheduled` and `booking.status_changed`. New endpoints are disabled until explicitly enabled.
5. Back up `velora-private/webhook-encryption.key` separately to encrypted offline storage. Restoring the database without the matching key makes existing endpoint secrets unreadable; do not regenerate the key to recover old secrets.
6. Configure the cPanel Cron Jobs UI to run `scripts/dispatch-webhooks.php` after HostSailor confirms the PHP CLI path.

Requests are signed as `sha256=<HMAC-SHA256>` over the exact JSON body and include delivery/event identifiers. The worker verifies TLS, refuses non-public destinations, pins the resolved public IPv4 address, disables redirects, limits request duration and applies bounded exponential retries. Payloads contain booking references and schedule/status metadata only; customer contact details, private notes, private locations and pricing are excluded. Delivery attempts are retained for operational review. Configure the receiver to verify signatures and deduplicate by delivery ID.

This is a generic outbound webhook transport, not a WhatsApp/SMS provider integration. It does not invent delivery success: a delivery is marked successful only after a 2xx response. Specific provider APIs, credentials, legal review and inbound webhook verification remain separate integration work.


## Encrypted backup archives

Database and project/private-media backup archives are now encrypted at rest with libsodium secretstream in bounded-memory chunks before checksums are recorded. The host-local key is `velora-private/backup-encryption.key` (directory 0700, key 0600) and is deliberately excluded from all project/file archives. Back up this key separately to encrypted offline storage and restore the exact same key before restoring any encrypted archive. Without it, encrypted backups are unrecoverable. Existing legacy unencrypted archives remain readable for migration, but all newly created archives are encrypted. Confirm the PHP sodium extension before enabling scheduled backups.


## S3-compatible encrypted off-site backups (migration 022)

Migration `022_remote_backup_storage.sql` adds remote replication status to the backup inventory. New database and file archives are client-side encrypted locally first, then can be uploaded to an owner-selected S3-compatible object store.

1. Copy `velora-private/backup-remote.example.php` to `velora-private/backup-remote.php` using cPanel File Manager. Keep the directory at 0700 and the real config at 0600.
2. Choose the provider and enter its HTTPS endpoint, region, bucket, access key ID and secret access key. Do not commit the real file. The example is disabled by default.
3. The uploader uses AWS Signature Version 4, verifies TLS, pins the destination to a public IPv4 address, disables redirects and uploads the already client-encrypted archive. Optional provider-side AES256 encryption is requested by default.
4. Check remote replication state in Super Admin → Platform operations → Backup history. A failed remote upload does not invalidate the local encrypted backup; it is recorded as failed and logged for retry/review. The retry worker is `scripts/sync-remote-backups.php`; schedule it in cPanel Cron Jobs (for example every 15 minutes) after confirming the PHP CLI path. Retries use exponential backoff and stop after eight attempts; inspect and correct the provider/configuration issue before manually creating a new backup.

The owner must configure bucket access policy, versioning, lifecycle/retention rules, region, data residency and restore credentials with the selected provider. No provider account or credentials are fabricated. Remote deletion and automatic lifecycle enforcement are provider-policy responsibilities; local backup retention remains separately governed. A successful upload is recorded only after the object store returns a 2xx response.


## Automated private-media malware scanning (migration 024)

An optional ClamAV daemon adapter is included for private evidence and gallery uploads. It uses ClamAV's INSTREAM protocol over a local Unix socket or loopback-only TCP; it does not invoke shell commands or contact a public scanner host.

1. Ask HostSailor whether a local ClamAV `clamd` daemon is available and obtain its Unix socket path or loopback port.
2. Copy `velora-private/malware-scan.example.php` to `velora-private/malware-scan.php` and set `enabled=true` plus the confirmed local connection details. Keep the directory at 0700 and the config at 0600.
3. Schedule `scripts/scan-private-media.php` in cPanel Cron Jobs using the PHP CLI path confirmed by HostSailor.
4. Review scan outcomes and errors under Super Admin → Private gallery & safeguarding. Only an explicit ClamAV `OK` marks a file clean; `FOUND` marks it rejected; timeouts/daemon errors mark it unavailable. Unavailable files remain inaccessible until requeued or independently scanned and reviewed.
5. If HostSailor does not offer clamd, leave automated scanning disabled and continue the existing independent malware-scan evidence workflow. Do not mark files clean without an actual scan.

Every automated/manual scan outcome is recorded in `private_media_scan_runs`. The worker checks the stored SHA-256 before scanning and is CLI-only. Scanner signatures must be updated by the hosting operator through their supported ClamAV service.


## Booking service capacity and multi-resource scheduling (migration 025)

Migration 025 adds owner-configured service concurrency limits, named resource pools (staff, rooms, vehicles, equipment or other), per-resource capacity/buffer windows, and global/resource-specific blackout windows. The Super Admin manages these at `/admin/booking-resources.php`. No sample resources, capacities or availability are seeded.

When a booking is scheduled or rescheduled, the CRM now checks the selected service limit, resource capacity and buffer, blackout windows, and the existing profile/administrator overlap rules inside the booking-calendar lock. Assignments are saved transactionally with the booking. Existing bookings remain unassigned until an administrator selects actual resources; no resource availability is inferred. Resource and service rules are only enforced after migration 025 is applied.


## Server-rendered metadata for static public routes

The public static HTML templates now carry source-controlled meta descriptions, relative canonical URLs, Open Graph title/description/type/URL and Twitter summary-card metadata. This covers the 35 model pages, 10 service pages, 26 language pages and the main public homepage, indexes, booking, contact, FAQ, blog, membership and policy routes. These pages remain non-executable HTML; no PHP was injected into the converted public templates. The login page remains explicitly `noindex,nofollow`.

Dynamic profile and service routes continue to use the DOM-based SEO helper and published route overrides from the Super Admin SEO manager. Static HTML metadata is currently source-controlled and does not automatically consume database SEO overrides. Reciprocal hreflang, route-by-route editorial review, Google Search Console OAuth/API and live crawler acceptance remain separate release checks.

## Internal SEO crawl diagnostics (migration 026)

Migration 026 stores crawl runs, page metadata and issue reports. The crawler is disabled by default. Copy `velora-private/seo-crawler.example.php` to `velora-private/seo-crawler.php`, set the staging HTTPS origin, then schedule `scripts/seo-crawl.php` using cPanel Cron Jobs. It reads the sitemap, maps sitemap paths onto the configured origin (so staging can be crawled even when the published sitemap uses the live hostname), checks same-origin links and redirects, and reports HTTP errors, missing titles/descriptions/canonicals, off-origin canonicals and duplicate titles. It pins requests to public DNS, verifies TLS, refuses off-origin redirects, uses a page/response cap and is CLI-only.

Open `/admin/seo-crawl.php` to review reports. This is an internal technical crawler, not Google Search Console integration; Search Console OAuth/API credentials and provider account setup remain separate.


## Mandatory administrator MFA policy (migration 027)

Migration 027 adds a central MFA enforcement policy, disabled by default to avoid unexpectedly locking out existing administrators. Before enabling it, each administrator should configure an authenticator and store single-use recovery codes. A Super Admin with MFA enabled can enable the policy at `/admin/security-policy.php`. Administrators without MFA are routed into a restricted, password-reauthenticated enrollment flow and cannot access the dashboard until they verify a TOTP code. Existing sessions without MFA are revoked when enforcement is observed. Mandatory MFA cannot be disabled from an individual account while the central policy is active.

The MFA encryption key must remain in private storage with 0600 permissions and be backed up separately. The central policy defaults to off; the owner must enable it after confirming recovery readiness. If the policy table is unavailable, the authentication helper fails closed and requires enrollment.


## Two-person approval for sensitive administrator changes (migration 028)

Migration 028 adds an allow-listed approval queue. Requesters and approvers must both have authenticator MFA enabled, and the approver must be a different Super Admin. Requests expire after 48 hours. The workflow currently protects central MFA policy changes, Super Admin role promotion/demotion and Super Admin account status changes. Super Admin promotion cannot be approved until the target account has enrolled MFA. The approval page executes only the exact payload that was requested and records the requester, approver, result and audit events.

Create a second administrator account with a non-Super Admin role and have that account enroll MFA. The first second-Super-Admin promotion may use a one-time bootstrap exception requiring both the requester and target to have MFA enabled, because a sole Super Admin cannot obtain a second approver before another Super Admin exists. After two active Super Admins exist, promotions/demotions and Super Admin status changes require a distinct approver through `/admin/approvals.php`. Other destructive workflows (privacy erasure, backup restore and data-retention execution) remain separately gated and are not represented as covered by this approval queue.


## Privacy-first analytics and form funnels

Analytics collection is disabled until a visitor selects **Allow analytics**. **Reject analytics** stores a rejection preference; the footer's **Privacy choices** control lets visitors change it. The event endpoint independently checks the consent cookie, so client-side UI alone is not the privacy boundary. Page views, contact clicks and form starts are aggregate events. Successful booking, membership and contact submissions are counted only after the database transaction commits and only when consent is accepted. Event rows contain event key, route and locale only; no session identifier, IP address, form values or customer message is stored. The Platform Operations → Analytics report shows 30-day booking and membership funnel counts/rates.

The privacy notice has been updated to describe this behavior. Review the wording with the organization's privacy/legal adviser before production rollout; this implementation is not a legal compliance certification.


## Localized CMS routes and site chrome (migration 029)

Migration 029 adds localized page slugs, translation publication/review states and per-section translations. The Super Admin can edit translations at `/admin/page-localizations.php`. The default-language Pages editor remains the source of truth for the original route. Public locale prefixes (for example `/fr/booking/`) are resolved by Apache to `localized-route.php`; translated CMS slugs map safely to their default-language static route. Only published translations are returned, and missing translations fall back to the default language.

Navigation labels and managed header/footer taglines/brand descriptions can be translated with catalog keys `nav.<menu-key>.<item-id>`, `chrome.header.tagline`, `chrome.footer.tagline`, `chrome.footer.brand_description` and `chrome.footer.address`. The native language selector writes locale-prefixed paths, internal links preserve the selected locale, and the dynamic sitemap emits published CMS/blog alternates. CMS data endpoints use no-store caching because their content is locale-specific. Translate and review actual copy before publishing; no machine-translated or invented language content is seeded.


## Code-completion additions (migrations 021–029)

- Outbound integrations: /admin/integrations.php manages encrypted, disabled-by-default HTTPS webhook endpoints. Booking events are queued without customer contact details, private notes, private location notes or prices. The cPanel Cron worker scripts/dispatch-webhooks.php uses HMAC-SHA256 signatures, public-IP DNS pinning, TLS verification, no redirects, idempotent delivery IDs and bounded retries. This is a provider-neutral outbound interface; it is not a WhatsApp/SMS provider connector or inbound webhook receiver.
- Booking capacity: /admin/booking-resources.php manages service concurrency, resource capacity, buffer windows and blackout windows. Calendar create/reschedule operations perform capacity checks inside the existing booking transaction and serialized calendar lock.
- Internal SEO diagnostics: /admin/seo-crawl.php displays the internal crawler reports. Configure velora-private/seo-crawler.example.php for the staging origin and schedule scripts/seo-crawl.php. It is CLI-only, bounded, HTTPS-only, pins DNS to a public address, refuses off-origin redirects and checks HTTP status, title, description, canonical and duplicate titles. It does not integrate Google Search Console.
- Central administrator MFA: migration 027 adds a centrally controlled MFA requirement. It defaults off. A Super Admin with MFA enabled can submit a policy change at /admin/security-policy.php; migration 028 requires an independent MFA-enrolled Super Admin to approve it at /admin/approvals.php. The first second-Super-Admin bootstrap requires the target to enroll MFA before promotion.
- Sensitive-operation approvals: the approval queue protects central MFA policy changes, Super Admin role/status changes and privacy retention-policy changes. Requests expire after 48 hours, cannot be self-approved, bind the approved payload to expected prior values, and record requester, approver, operation and result. Retention settings are not applied until a different MFA-enrolled administrator approves them. Automated erasure, backup restore and other destructive workflows remain outside this approval automation pending legal and operational policy.
- Localized CMS routes: migration 029 adds locale-specific CMS page slugs and per-section translations with draft/review/approved/published states. Locale-prefixed routes are resolved by the Apache rewrite and localized-route.php; the sitemap emits published translations. Translation completeness across every static route and every navigation/footer string still requires editorial review.

## cPanel Cron Jobs to configure only after staging acceptance

Use the cPanel Cron Jobs interface (no Terminal required). Ask HostSailor for the PHP CLI binary path and use the absolute script paths. Do not create jobs for features that are not configured.

- Every minute: scripts/publish-scheduled.php (if scheduled publishing is used).
- Every 5 minutes: scripts/dispatch-webhooks.php (only after an endpoint is configured and explicitly enabled).
- Every 15 minutes: scripts/scan-private-media.php (only when a ClamAV daemon is supplied and configured).
- Daily or weekly: scripts/seo-crawl.php (only after the crawler config points to the staging origin and is enabled).
- Daily: scripts/sync-remote-backups.php (only after encrypted remote storage credentials are configured).
- Booking reminder worker: retain the existing configured reminder schedule and verify mail delivery before enabling.

All workers are safe to leave unscheduled while their feature remains disabled or unconfigured. Confirm log handling, timeouts and execution frequency with the host.


Schedule scripts/reconcile-safeguarding.php daily through cPanel Cron Jobs to expire safeguarding records after their configured expiry/review dates and revoke expired member grants. It does not delete evidence files or profile content. A verified withdrawal record immediately unlists the profile and revokes member/gallery access; the worker provides a second reconciliation path.


## Visual homepage layouts and editorial review (migration 030)

Homepage sections retain the existing typed section model and now accept a bounded JSON presentation object in `content_data`. Supported settings are `layout` (standard, wide, split, banner or cards), `alignment`, `theme`, `background`, `body_width`, `image_url`, `image_alt`, `image_position`, `eyebrow_visible`, and up to eight card objects (title, body, image_url, image_alt, url and button_label). The Super Admin editor validates keys, choices, lengths and same-site paths. The public and authenticated preview endpoints return the same settings; the public renderer builds content with text nodes and safe same-site links. Existing blocks with empty `content_data` retain the standard layout. Preview on staging at desktop and mobile widths before publishing.

Journal article publication now follows a version-bound review sequence: save draft revision → submit for review → independent reviewer approves or requests changes → publisher separately releases now or schedules. The review request stores the revision ID, revision number and SHA-256 digest. The decision and release handlers re-check the digest, and self-approval is blocked. A changed revision must be resubmitted. Scheduled release worker success marks the request published; a failed scheduled job returns the request to approved so the publisher can retry. The review queue is linked from the Super Admin dashboard. Migration 030 grants `publishing.review` to Super Admin; create a second authorized administrator with this permission to perform independent review. Do not treat this workflow as a substitute for staging acceptance or editorial/legal fact checking.


## Model badges

The Super Admin manages reusable model badges at `/admin/profile-badges.php`. The permission `profiles.badges.manage` is granted to the Super Admin role by migration 036. Badges are editorial/promotional only; the badge manager is not an evidence or safeguarding interface. The manager supports independent display controls for image overlays, individual profiles, VIP homepage cards and directory cards, UTC start/end scheduling, safe style/icon allowlists, revision snapshots, archive and audit events.

Migration 036 non-destructively reconciles existing `profile_attributes` rows whose key is `badge`: eligible labels (1–48 characters) are copied to reusable definitions and profile assignments. Original attribute rows are retained. Legacy values longer than 48 characters remain untouched for manual review. New badge definitions and assignments do not publish a profile and cannot bypass the existing publication, consent, age, image-release, withdrawal or media-scan gates.

For a fresh installation, import `database/database.sql` only into an empty database (it contains migrations 001–044), then apply only pending numbered migrations in dependency order through `/admin/database-migrations.php`. For an existing installation, back up first and use the authenticated migration manager; do not edit migration checksums or re-run applied migrations.


## Homepage section translations

Migration 037 adds per-language draft, independent review and MFA-protected publication for homepage section copy. Open `/admin/homepage-localizations.php` from the Homepage Builder. Public homepage data uses only published translations and falls back to the published default-language text. A translation cannot publish an unpublished homepage section or bypass its own UTC publication window. The default-language section remains managed in the Homepage Builder. Translation edits and workflow decisions are versioned and audited; the Super Admin role receives manage, review and publish permissions, while independent reviewers/publishers must be different from the author.


## Responsive navigation and footer columns

Migration 038 adds the `primary_mobile`, `header_secondary` and four independent `footer_column_*` menu locations. The existing `primary` menu remains the desktop/default fallback and the existing `footer` menu remains the footer fallback. Manage each location in `/admin/site-builder.php`; menu item permissions, CSRF checks, safe URL validation, reparenting and ordering remain enforced. The public renderer uses the mobile menu when configured, otherwise it falls back to the primary menu. Footer columns render only when at least one custom column contains a visible link; while custom columns are populated, the existing footer menu remains visible as an Additional links column.


## CSP report-only rollout

Migration 040 stores privacy-minimized browser CSP reports. `.htaccess` emits a report-only policy to `/csp-report.php`; the endpoint limits request size and per-IP-hash rate, stores only URL paths, blocked hosts/schemes, directives, line/column and hashed client identifiers, and never persists raw IP addresses, user agents or query strings. Review recent reports at `/admin/csp-reports.php`. This is telemetry, not an enforcing CSP or a security certification; remove legacy inline dependencies and complete browser testing before enabling enforcement.


## Release-candidate integration addendum — 11 December 2026

The current release adds numbered migrations 036–044 to the consolidated 001–044 fresh-install bundle. Existing databases must apply only migrations not already recorded, in dependency order, through the authenticated Super Admin migration manager; do not edit or re-run already-applied migration files.

- Model badges: Super Admin definitions, editorial/promotional taxonomy, surface-specific display flags, scheduling, revisions, rollback, archive/restore, individual and bulk profile assignment, and a live editor preview. Badge records are not safeguarding evidence and must never claim identity, adult status, consent or verification.
- CMS routes: published default and localized CMS pages are rendered in the initial PHP response, including structured sections, canonical/robots/Open Graph/Twitter metadata and published hreflang alternates. Client-side CMS hydration detects server-rendered pages and does not replace them.
- Homepage translation workflow: editor, MFA reviewer and independent publisher permissions are independently checked; reviewer/publisher-only accounts can open the queue without edit permission.
- CSP diagnostics: report-only intake accepts legacy and Reporting API JSON formats, stores no raw IP/user-agent/query values, and requires a private high-entropy VELORA_CSP_HASH_KEY. CSP reports have an owner-configurable 30-day default retention policy, disabled until approved and enabled by the owner. Every retention-policy change is now subject to the independent MFA-gated two-person approval workflow.

CI evidence is limited to the exact commit and hosted runner. It does not establish cPanel PHP extensions, database grants, migrations, private path permissions, mail, cron, browser behavior, accessibility, performance, external credentials or restore success. Those remain staging acceptance gates.


## Combined model verification and consent onboarding

Use one completed PDF per model: [Combined Model Verification, Consent & Image Release Form](forms/COMBINED-MODEL-VERIFICATION-CONSENT-RELEASE-FORM.md).

1. In **Admin → Private Media**, choose **One combined model verification & consent PDF** and upload the signed PDF once.
2. Select only the public-profile, public-website, VIP-homepage and/or private-gallery permissions that are explicitly granted in the signed document. No permission is preselected.
3. The application creates four linked safeguarding records—identity check, age check, written consent and image release—against the same private media asset. The file remains private and pending scan.
4. Complete the independent malware scan. A combined document cannot be verified until the scan is clean.
5. In **Combined model evidence review**, independently confirm identity, adult age, written consent and image-release scopes. Enter the numeric displayed age (18 or older), the model's declared availability and non-sensitive verification references. Submit once to update all four records, the profile's consent confirmation, displayed age and availability in one transaction.
6. If any check fails, reject the linked records. Do not use the combined form for withdrawal requests; upload a genuine withdrawal request as its own record so emergency takedown remains explicit and auditable.
7. Publish only after an approved public photograph, current evidence, clean scans, reviewed availability and all other publication requirements pass.

The signed declaration is not, by itself, proof of identity or age. An authorised reviewer must independently verify both. Store only the minimum necessary verification references; avoid retaining full identity-document numbers or copies unless legally required.

### Migration 044

Migration `044_combined_model_evidence_upload.sql` adds the `combined_evidence` private-media class. It is included in `database/database.sql` and the fresh-install migration checksum registry. On an existing staging database, take a backup and apply migration 044 through **Admin → Database Migrations**. Do not import the consolidated fresh-install SQL over a populated database.
