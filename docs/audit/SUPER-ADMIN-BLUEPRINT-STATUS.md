# Velora Privé — Super Admin blueprint status and theme design research

This document reconciles the supplied **Complete Super Admin Dashboard Feature Blueprint** with the current repository. It distinguishes existing code from work that still needs implementation or live-host verification. A dashboard link is not treated as proof that a workflow is complete.

## Benchmark observations used for the two optional themes

Research reviewed the public homepages of [Dolls & Roses](https://www.dollsandroses.com/) and [XO Love](https://xolove.uk/) on 8 December 2026.

- **Dolls & Roses** presents a broad discovery architecture: model and destination navigation, city groups, experience categories, feature filters, name search, and a large profile-card catalogue. Velora's optional **Discovery Noir** theme applies a more discovery-led hierarchy to the existing profile, destination, service and card structures.
- **XO Love** presents a more curated journey: a concise model selection, popular service links, a private-concierge invitation, and prominent discretion/privacy messaging. Velora's optional **Concierge Ivory** theme applies a quieter editorial rhythm, warmer surfaces, more whitespace and restrained card styling to existing content.
- These are design-pattern references only. Velora does not copy their logos, copywriting, photography, proprietary assets or exact page layouts. The theme selector changes CSS presentation and never changes profile or business data.

## Appearance behaviour

- `classic` is seeded by migration 009 and is the unchanged current Velora design. It remains the default.
- `discovery-noir` and `concierge-ivory` are optional themes selected by the Super Admin in `/admin/themes.php`.
- The setting is stored in `site_settings`; the public endpoint exposes only an allowlisted theme key.
- The `themes.manage` permission is granted to the `super_admin` role only, and the page independently checks that role.
- Every theme change is recorded in the audit log. The original design is restored by selecting `classic`.
- Browser checks are still required on the live HostSailor staging deployment for every route, mobile breakpoint, contrast, navigation, profile card and form.

## Blueprint implementation inventory

### Implemented in the current codebase (subject to live-host verification)

- Administrator login, secure sessions, role/permission checks, password reset, session revocation and audit history.
- Dashboard with live SQL record counts, user/role administration, system-health checks and admin-session tools.
- Profile records, profile attributes, individual profile photographs, media relationships, publication state, soft deletion and profile-location associations.
- Existing profile source import with retained source snapshots and legacy-review safeguards.
- Country, city and location management; service catalogue management.
- Enquiries and membership administration.
- FAQ management, translation catalog administration, SEO metadata management.
- Structured page CMS and page-section management.
- Import of eligible existing static-page HTML into SQL, with a retained source snapshot, sanitization and a restore-to-source action.
- Public rendering for the migrated profiles, services, FAQs, SEO metadata and eligible static-page content.
- Super Admin-only website theme selection with the current appearance as the default.
- Structured header/footer manager with draft/published separation, revision history, restore-to-draft, responsive identity/contact preview and public rendering of the published configuration. Existing payment methods and exact published address are retained.
- Primary/footer menu management with nested links, add/edit/reparent/reorder/hide/show and safe leaf deletion; public responsive navigation with keyboard handling, focus containment and skip link.
- Optional administrator TOTP MFA with encrypted host-local secret storage, post-password challenge, one-time recovery codes, rotation and self-service disable.
- Translation lifecycle with draft/review/approved/published states, revision snapshots, reviewer/publisher permissions and published-only public translation lookup.
- Verified-identity access/portability JSON export with restricted Super Admin permission, request scope checks, password-hash exclusion, SHA-256 audit, record-count log and request event history. Erasure completion is explicitly blocked until an approved erasure executor is implemented.

### Partial or incomplete — do not describe as fully delivered

- Dashboard overview: currently basic record counts, not the complete operational widgets, trends, notifications or analytics described in the blueprint.
- Homepage management: structured sections can be created, edited, ordered and published; drag-and-drop, rich block types, full-page preview, scheduled section publishing and version comparison remain incomplete.
- Page management: structured CMS and imported static HTML cover only eligible routes. Interactive forms/routes remain dedicated code-backed flows; complete page lifecycle, duplication, scheduled publication, version comparison and navigation placement are not complete.
- Profiles and safeguarding: profile/photo editing is available, but age/identity/consent evidence workflows, review expiry, private document vault, rights/consent scope and emergency takedown governance require further work.
- Locations: countries and cities are managed, but the full country → city → destination → profile relational model and all landing-page workflows need further verification.
- Bookings: enquiries and membership workflows exist; a complete booking pipeline, assignment, calendar, conflict checking, reminders and full booking history are not complete.
- Media: public media management exists. Private gallery authorization, restricted identity/consent documents, albums/folders, usage tracking, image transformations and malware scanning remain incomplete.
- Translations: catalogs and administration exist; complete public translation runtime, translated route coverage, language fallback, hreflang and localized sitemap behaviour remain incomplete.
- SEO: route metadata exists; sitemap index, crawl diagnostics, broken-link monitoring and full redirect governance remain incomplete.
- Security centre: sessions, RBAC, audit, event triage, failed-login threshold monitoring and optional TOTP MFA exist; central mandatory-MFA policy, broader anomaly alerts, automated malware scanning and full ASVS verification remain outstanding.
- Deletion and recovery: some modules have archive/soft-delete controls, but there is no universal recycle bin, dependency-aware deletion engine or full privacy-erasure workflow.
- Header/footer controls: structured content, responsive navigation, contact/social fields and rollback are available, but separate desktop/mobile menu variants, full public-route preview, multilingual header/footer translations and a complete footer column builder remain incomplete.
- General website settings: public contact channels, themes and header/footer identity are manageable; broader brand, homepage, functional, maintenance and integration settings are not complete.

### Not yet implemented as dedicated end-to-end modules

- Analytics and reporting: privacy-minimised page views, operational CSV, same-window enquiry-to-booking/confirmation indicators, service breakdown and top-route counts are implemented. Cohort-based funnels, attribution, retention cohorts and scheduled reports remain outstanding.
- Editorial: multilingual blog and announcement authoring, category/tag taxonomy with localized labels, per-language revision snapshots, scheduled publishing and public category/tag filters exist. Separate author profiles/roles, revision diff/restore, multi-stage approval and content withdrawal remain incomplete.
- Full booking CRM: month/week/day calendar views, conflict-checked rescheduling/reassignment, booking notes, status events and manual reminders exist. Consent-gated email reminders have a CLI delivery worker; WhatsApp/SMS integrations, provider webhooks, retry management, multi-resource conflict rules and external WhatsApp/SMS/provider delivery integrations remain incomplete. Booking events, private notes, outbound email records and reminder statuses are visible in the CRM history.
- Complete safeguarding automation: private files and member-specific gallery grants exist; automated malware scanning, expiry enforcement, incident playbooks and emergency takedown automation remain outstanding.
- Full multilingual publishing: translation catalog/runtime foundations exist; complete static-route translation coverage, translated navigation/footer, full translation coverage reports, reciprocal hreflang, locale-specific URL routing and localized sitemaps remain incomplete.
- SEO diagnostics and Search Console integration, including broken-link, duplicate metadata, missing-alt and crawl diagnostics.
- Privacy/data-request execution: intake and identity review exist; automated erasure execution, policy versioning, legal deadline and retention automation remain outstanding; access/portability export generation and audit are implemented.
- Database/file backup: CLI backup and restore exist; encrypted off-site replication, automated retention and restore rehearsals remain outstanding.
- Central MFA enforcement, full maintenance/deployment controls and integration management.

## Release discipline

A feature is not production-accepted merely because its PHP file exists or its CI test passes. Before release, verify migrations on a database backup, run import actions, confirm record counts, exercise role boundaries and destructive actions, inspect every affected public route on staging, test mobile/accessibility, rehearse backup restoration and obtain owner approval. Do not fabricate profile verification, consent, availability, locations, testimonials, legal identity or other business facts.


## Additional platform operations and Super Admin work in progress (branch: `feat/velora-blueprint-continuation-main`)

The following database-backed foundations and admin/public workflows have now been added on a separate branch. They remain subject to CI and HostSailor staging verification and must not be described as production-complete:

- Additive migrations 010–018 add booking operations/events/messages/reminders, restricted private media and safeguarding records, testimonial review decisions, announcements, privacy requests, identity verification evidence and audit, security events and MFA storage, first-party analytics, report exports, backup job history and homepage blocks.
- Homepage section creation/order/status, primary/footer navigation add/edit/reparent/reorder/hide/show/safe leaf deletion, versioned header/footer settings, public section/menu/chrome endpoint and first-party responsive renderer.
- Booking slot creation from stored booking enquiries, overlap checks for assigned profile/admin, held status and event history.
- Public privacy request intake with CSRF and hashed-IP throttling; admin identity-state and request-status review.
- Security-event queue and triage; repeated failed admin sign-ins create high-severity events; permission denials enter audit history; optional encrypted TOTP MFA with current-password enrollment reauthentication, replay-resistant counters, one-time recovery-code workflows and audited recovery sign-ins.
- Staff-only private file quarantine, checksum, outside-document-root storage, clean/rejected scan-state recording, private gallery associations, safeguarding review and audited downloads.
- Reviewed translation lookup/fallback endpoint and client runtime for explicitly tagged strings; migration 016 adds draft/review/approved/published workflow, version tracking and published-only public lookup. Translated blog, homepage blocks and announcements use default-language fallback.
- Database-backed journal pages, published announcement rendering and consent-gated testimonial output.
- Dynamic sitemap augmentation for existing sitemap URLs plus eligible SQL-managed pages, profiles and journal entries.
- Privacy-minimised page-view event counting, operational metrics and CSV reporting.
- CLI-only compressed database backup/restore with checksum verification and pre-restore snapshot.

### Remaining implementation gaps after this branch

The branch does **not** complete every requested area. The detailed acceptance list in `docs/PLATFORM-OPERATIONS.md` is authoritative. Key gaps include rich drag/drop homepage editing and visual previews; full navigation editing/reordering/mobile preview; rescheduling and full calendar/communications/reminder automation; member-authorized private gallery; automated malware scanning; full site-wide translation coverage and localized SEO/hreflang; complete blog editing/scheduling/taxonomy and translated content; public testimonial withdrawal/consent evidence lifecycle; automated privacy export/erasure and retention; centrally enforced MFA policy and broader anomaly monitoring; advanced analytics/funnels; and encrypted/off-site file plus database backup with restore rehearsal.

Do not merge or deploy until the new branch CI is green, the migration sequence is reviewed, and the new workflows have been tested on staging. Production deployment remains owner-controlled.
