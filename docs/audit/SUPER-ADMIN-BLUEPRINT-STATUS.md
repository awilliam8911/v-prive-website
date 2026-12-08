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

### Partial or incomplete — do not describe as fully delivered

- Dashboard overview: currently basic record counts, not the complete operational widgets, trends, notifications or analytics described in the blueprint.
- Homepage management: structured page sections exist, but a dedicated homepage builder with drag-and-drop, section scheduling, full preview and version comparison is not complete.
- Page management: structured CMS and imported static HTML cover only eligible routes. Interactive forms/routes remain dedicated code-backed flows; complete page lifecycle, duplication, scheduled publication, version comparison and navigation placement are not complete.
- Profiles and safeguarding: profile/photo editing is available, but age/identity/consent evidence workflows, review expiry, private document vault, rights/consent scope and emergency takedown governance require further work.
- Locations: countries and cities are managed, but the full country → city → destination → profile relational model and all landing-page workflows need further verification.
- Bookings: enquiries and membership workflows exist; a complete booking pipeline, assignment, calendar, conflict checking, reminders and full booking history are not complete.
- Media: public media management exists. Private gallery authorization, restricted identity/consent documents, albums/folders, usage tracking, image transformations and malware scanning remain incomplete.
- Translations: catalogs and administration exist; complete public translation runtime, translated route coverage, language fallback, hreflang and localized sitemap behaviour remain incomplete.
- SEO: route metadata exists; sitemap index, crawl diagnostics, broken-link monitoring and full redirect governance remain incomplete.
- Security centre: sessions, RBAC, audit and basic health checks exist; MFA, advanced anomaly alerts, security-event triage and full ASVS verification remain outstanding.
- Deletion and recovery: some modules have archive/soft-delete controls, but there is no universal recycle bin, dependency-aware deletion engine or full privacy-erasure workflow.
- General website settings: public contact channels and appearance are manageable; the broader brand, homepage, functional, maintenance and integration settings are not complete.

### Not yet implemented as dedicated end-to-end modules

- Full analytics and business intelligence, exportable reports and privacy-governed traffic analytics.
- Navigation and footer builder with nested menus and mobile-menu management.
- Blog/article editorial workflow, categories/tags/authors and scheduled publishing.
- Testimonials with publication permission workflow.
- Announcements and scheduled banners.
- Full booking calendar and communication-history CRM.
- Complete private gallery and restricted safeguarding document management.
- Sitemap/robots/redirect diagnostics and Search Console integration.
- Privacy/data-request centre, policy versioning and retention automation.
- Database backup, scheduled backup, restore rehearsal and recovery history.
- Maintenance mode, deployment history and integration management.

## Release discipline

A feature is not production-accepted merely because its PHP file exists or its CI test passes. Before release, verify migrations on a database backup, run import actions, confirm record counts, exercise role boundaries and destructive actions, inspect every affected public route on staging, test mobile/accessibility, rehearse backup restoration and obtain owner approval. Do not fabricate profile verification, consent, availability, locations, testimonials, legal identity or other business facts.
