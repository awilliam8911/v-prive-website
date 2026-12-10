# Velora Privé — Historical Super Admin and platform implementation status

> **Historical snapshot notice:** This status register was written against the PR #14 / 29-migration baseline. Later merged work (including PRs #15–#24) changes the implementation and repository inventory described below. Do not use the old “remaining gaps” or hosting checklist as the current release register. See [docs/ARCHITECTURE.md](../ARCHITECTURE.md) and [Phase 03 unified architecture audit](PHASE-03-UNIFIED-ARCHITECTURE.md) for the current source baseline and remaining acceptance boundaries.

**Historical audit date:** 10 December 2026  
**Merged main:** f958f1331d433c84155d5bbb0ac9a1857f66dac1 (PR #14 merged; CI run 48461454972 passed)  
**Starting point:** main@8ff696c711ba21e07a744cc21b1ee982d28bf9e9  
**Scope:** Source-level repository audit and remediation. This is not a HostSailor deployment certificate, penetration test, legal opinion or live-data verification.

## Executive finding

The repository contains a substantial PHP/MySQL platform: 29 numbered database migrations, permission-gated Super Admin modules, public data endpoints, content import/rendering workflows and a PHP 8.3/8.4/8.5/8.6 CI matrix. The merged code-completion tranche adds outbound webhooks, encrypted remote backups, optional ClamAV scanning, booking capacity, internal SEO crawling, central MFA policy, two-person approvals, localized CMS routes and safeguarding expiry/withdrawal automation. The original classic theme, five payment methods and approved address are protected project requirements.

The codebase is **not yet production-accepted**. Some requested functionality is intentionally gated on verified owner information or external hosting/provider capabilities. A green CI run proves repository checks only; it does not prove that HostSailor's database, mail, private storage, cron, Apache configuration or browser behavior works.

## Implemented in source (subject to staging acceptance)

- SQL schema, seed data, PDO configuration, checksum-verified migration runner and migrations 001–030.
- Super Admin setup/login, password hashing, CSRF, role/permission checks, session controls, password recovery, audit history, TOTP MFA with replay protection/recovery codes, central mandatory-MFA policy and restricted enrollment, plus two-person MFA-gated approvals for MFA policy and Super Admin role/status changes.
- Version-locked journal editorial review/release workflow and responsive visual homepage layout controls, plus CRUD and moderation modules for profiles, individual profile media, services, enquiries, destinations/cities, memberships, FAQs, SEO metadata, translations, pages/sections, navigation, site chrome, editorial content, booking operations, privacy requests, security events, private media, analytics, themes, audit and system health.
- Public SQL-backed form persistence, directory/service/profile rendering paths, eligible static-page rendering, journal/announcement rendering, allowlisted public data endpoints, dynamic/localized sitemap additions, and a configurable internal SEO crawler for status/title/description/canonical/duplicate-title diagnostics.
- Booking calendar, profile/admin conflict checks, status history, private notes, manual reminders, a consent-gated email reminder worker, service concurrency, staff/room/vehicle/equipment capacity, buffer/blackout rules and signed outbound booking webhooks.
- Private media quarantine and outside-document-root storage, manual scan evidence, optional ClamAV daemon integration, profile-scoped safeguarding review, member-specific gallery grants, scheduled evidence/grant expiry and verified-withdrawal takedown across public/member/booking paths.
- Privacy request intake, staff-recorded identity review, scoped access/portability export and audit records.
- Translation lifecycle with draft/review/approved/published states, localized CMS page/section slugs, locale-prefixed routes and published-only localized sitemap alternates.
- Editorial authoring for journal posts and announcements, taxonomy, revisions and scheduled publication.
- Opt-in anonymous page-view and event analytics, booking/membership/contact funnels, operational reporting and CSV export.
- Database/file backup and restore runners with checksum checks, pre-restore snapshots and libsodium secretstream encryption; optional S3-compatible SigV4 off-site replication with bounded retries; CLI-only by design.
- Classic design remains default; optional Discovery Noir and Concierge Ivory themes are Super Admin controlled.
- Homepage builder now includes section types, drag-and-drop ordering, keyboard-accessible move controls, UTC start/end publication windows, revision snapshots and comparison of the two latest saved revisions. Super Admins can preview draft/published sections on the actual homepage through a no-store endpoint protected by the admin session cookie.
- Locale-cookie-dependent homepage configuration, announcement and translation endpoints use private no-store caching with Vary: Cookie, preventing shared caches from mixing visitors' selected languages. Announcement publication windows are parsed, stored and evaluated in UTC.
- Homepage VIP catalogue source contains exactly the twelve requested profiles. Public profile routes, directory data and homepage VIP cards now fail closed unless SQL publication, written consent, adult age evidence (numeric age attribute at least 18), reviewed availability and an active public photo are present. The importer never creates consent or age evidence. The twelve names are: Angel, Anna, Chloe, Ella, Emily, Emma, Jenny, Lizzy, Monica, Nicole, Nina and Tina. The dedicated importer action refreshes only these twelve profiles and matching galleries; it does not replace the full-catalogue import workflow. Public delivery additionally requires an active public photo, numeric adult-age attribute, four current clean/verified safeguarding evidence classes and no verified withdrawal record.

## Remaining code and product implementation gaps

| Area | Current state | Still incomplete |
|---|---|---|
| Dashboard | Basic SQL counts, permission-filtered operational queues for privacy/security/safeguarding/booking/publishing/backups, and module links | Trend visualizations, configurable widgets, alert/notification preferences and richer cross-module summaries |
| Homepage builder | Typed sections, ordering, UTC scheduling, revision comparison and authenticated preview on the real homepage | Richer block-specific layouts/content fields, locale-specific section editing/review and scheduled section notifications |
| Page CMS | Eligible static-page content and structured sections | Interactive route editing, page duplication, complete lifecycle, page-wide preview, scheduled publication for every page type and navigation placement automation |
| Header/footer | Draft/publish snapshots, revision history, rollback, responsive public renderer and primary/footer menus | Independent desktop/mobile menu sets, complete route-by-route preview, multiple custom menu locations, full footer-column builder and translated chrome |
| Profiles/safeguarding | Profile records, photo management, publication states, private evidence records, consent-scoped media controls, scheduled evidence expiry/review reconciliation and verified-withdrawal emergency takedown across public routes, VIP/directory, sitemap, bookings and member gallery | Owner-approved renewal notifications, incident playbooks and wider emergency response automation |
| Locations | Country/city administration and profile-location associations | Owner-verified serviceability, complete destination hierarchy/landing-page content and verified profile-to-city relationships |
| Booking CRM | Calendar, assignment, profile/admin overlap checks, rescheduling, event history, notes, consent-gated email reminder worker, signed outbound booking webhooks, configurable service concurrency, staff/room/vehicle/equipment resource capacity, buffer windows and global/resource blackout rules | WhatsApp/SMS provider delivery, inbound provider webhooks and integrated external-channel history |
| Private media | Quarantine, external storage, manual/optional ClamAV scan, scan audit, member-specific grants, expiry reconciliation and verified-withdrawal takedown | Member gallery share links, owner-approved renewal notifications and reviewed migration of legacy shared-gallery files |
| Translations | Translation catalogue, workflow states, tagged-string runtime, localized CMS page/section slugs, locale-prefixed routes and published translation sitemap alternates | Complete static-route translation coverage, translated navigation/footer, reciprocal hreflang across all dynamic routes and audited coverage reporting |
| Editorial | Journal/announcement editor, taxonomy, revisions and scheduled publication | Visual revision diffs, author/reviewer role separation, configurable multi-stage approval, content withdrawal and scheduled notification delivery |
| Privacy | Request intake, manual identity verification records, access/portability export and audit | Approved erasure executor, automated statutory deadlines, retention schedules, policy versioning and automated deletion/retention evidence |
| Security | RBAC, audit, event triage, TOTP MFA, optional central mandatory-MFA policy, restricted first-login enrollment, two-person MFA-gated approval for MFA policy and Super Admin role/status changes, optional ClamAV scanning | Broader anomaly detection, dual approval for privacy erasure/backup restore/destructive retention, and independent penetration/ASVS assessment |
| Analytics | Privacy-minimised page views, operational metrics and CSV | Attribution, conversion funnels, retention cohorts, scheduled reports, consent-aware analytics controls and richer exports |
| SEO | Editable route metadata, public metadata hydration, localized sitemap alternates and configurable internal crawl diagnostics for HTTP status, title, description, canonical and duplicate titles | Server-rendered metadata for every dynamic route, missing-alt reporting, richer redirect/link trend dashboards and Search Console integration |
| Backups | CLI database/file backup and restore, checksums, pre-restore snapshots, libsodium secretstream encryption at rest, optional S3-compatible SigV4 off-site replication, Super Admin remote status/attempt monitoring and bounded retry worker | Owner-configured bucket lifecycle/retention, provider-side restore rehearsal and witnessed recovery evidence; remote credentials/provider and restore test still require owner/host setup |
| Settings/integrations | Contact channels, theme, site chrome, provider-neutral signed outbound webhook endpoints, encrypted secret storage, SSRF-resistant delivery and bounded retries | Provider-specific credential lifecycle/health, inbound webhook verification, maintenance controls and deployment controls |

Migrations 021–029 add the follow-on code-completion tranche: encrypted outbound webhooks; encrypted S3-compatible remote backup replication; optional ClamAV scanning; booking service/resource capacity; internal SEO crawl reports; central mandatory MFA; two-person approvals for sensitive administrator changes; and localized CMS routes. These features are configurable and default disabled where activation would create operational or lockout risk. External communication, analytics, antivirus, off-site storage and Search Console still require provider selection, credentials and privacy review. Safeguarding and privacy execution require approved policies and owner/legal decisions. No fake integrations or success states should be added.

## Hosting and owner acceptance blockers

The following cannot be honestly marked complete from repository code alone:

1. Apply migrations 002–020 to a backed-up staging database through phpMyAdmin and verify the actual schema/checksum state. Do not rerun migration 006 on a partial installation.
2. Confirm PHP version and required extensions (pdo_mysql, fileinfo, GD/WebP, ZipArchive where file backups are used) in cPanel.
3. Confirm private directory/file permissions, HTTP denial and outside-document-root private media storage.
4. Verify real SQL inserts, transactions, rollback, concurrency and role-denial behavior.
5. Configure a controlled sender/recipient mailbox; verify SMTP/PHP mail, SPF, DKIM and delivery.
6. Configure cPanel Cron Jobs through its UI for scheduled publishing/reminders/backups only after the host confirms the PHP CLI binary and command paths. No Terminal or SSH is assumed.
7. Complete independent malware scanning until an approved scanner integration is selected.
8. Run browser tests on desktop/tablet/mobile, keyboard/screen reader, console/network, all routes and all critical forms.
9. Record Lighthouse/Core Web Vitals and complete manual WCAG review.
10. Verify every profile's adult status, identity, image rights, publication consent and permitted gallery scope; verify location and availability data. Never infer these from a folder or photograph.
11. Confirm legal operator identity, jurisdiction, privacy contact, lawful basis, retention and third-party disclosures with the business and legal adviser.
12. Verify backup restoration on an isolated staging database/filesystem and record the rollback evidence.

## Protected business requirements

- Preserve all five payment methods: Cryptocurrency, Visa/Mastercard, Bank Transfer, Zelle and PayPal. They are preferences only; no card processing or checkout is implied.
- Preserve the exact currently approved published address.
- Do not publish numeric booking or membership prices.
- Do not invent profile age, identity, consent, availability, location, testimonials, coverage, legal identity or customer records.
- Keep the original classic theme as the default.
- Test on staging first. Production deployment requires separate explicit owner approval.

## Test evidence

CI runs PHP 8.3, 8.4, 8.5 and 8.6, PHP lint, JavaScript syntax checks, regression tests and protected-content/data validation. The audit branch adds regression tests for homepage scheduling, revision/order, authenticated preview, locale cache isolation, UTC announcement scheduling, operational dashboard queues and profile publication/consent/age gates.

CI does not exercise a real HostSailor database, mail server, private filesystem, Cron Jobs configuration, browser rendering, third-party provider or production records. Record the final workflow run and its per-version result before merge.

## Release decision

**Not production-ready until the hosting and owner acceptance blockers above are evidenced.** Source implementation can be merged to a staging/release branch after review and CI, but a merge is not a deployment. No production change is authorized by this audit.
