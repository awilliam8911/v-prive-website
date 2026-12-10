# Phase 02 — Historical Architecture and Code Quality Review

> **Historical snapshot notice (10 December 2026, before public PHP route unification and later Super Admin/environment releases):** the file inventory, architecture description and remaining-work list below describe the earlier Phase 02 audit. They are not a current statement of repository contents or outstanding work. For the current implementation, file counts, CI coverage and hosting acceptance boundaries, see [docs/ARCHITECTURE.md](../ARCHITECTURE.md). This historical record is retained to preserve the audit trail.

**Merged main commit:** `f958f1331d433c84155d5bbb0ac9a1857f66dac1` (PR #14)  
**Last updated:** 10 December 2026

## Architecture

- Public website: static HTML, vanilla JavaScript and CSS; no frontend build step is required.
- Application backend: PHP 8.3–8.6 CI matrix, Apache/LiteSpeed-compatible routing and PHP endpoints.
- Database: MySQL/MariaDB through PDO with numbered, checksum-verified SQL migrations (001–029).
- Administration: SQL identities, RBAC, session revocation, audit logs, password reset, TOTP MFA, central MFA policy and a two-person approval queue for selected sensitive operations.
- Content: static source pages plus SQL-managed services, profiles, homepage sections, site chrome, CMS pages, translations, journal taxonomy/revisions and scheduled publication.
- Public profile delivery: SQL publication gates with current consent, adult-age, active public photo and safeguarding evidence; verified withdrawal blocks public/member/booking paths.
- Booking: SQL CRM/calendar, concurrency and multi-resource capacity, buffer/blackout rules, reminder worker and signed outbound webhook outbox.
- Private media: outside-document-root storage, random keys, checksums, quarantine, manual or optional ClamAV scan, per-member grants and non-destructive withdrawal/expiry takedown.
- Backups: database/file archives encrypted using libsodium secretstream, optional S3-compatible SigV4 remote replication and bounded retry worker.
- SEO: dynamic sitemap, metadata hydration and a configurable internal CLI crawler. Search Console OAuth/API integration is not configured.
- Integrations: provider-neutral outbound webhooks; provider-specific messaging and inbound webhook adapters require owner-selected providers and credentials.

## Repository-wide validation

The code-completion candidate inventory contains 888 tracked paths at the current audit snapshot, including 171 PHP files, 14 JavaScript files, 92 HTML files, 53 PHP regression tests and 29 SQL migrations. CI syntax-checks all PHP and JavaScript files, executes the regression suite across PHP 8.3, 8.4, 8.5 and 8.6, and runs the project data/content validator. The validator parses all repository JSON data, checks required payment methods and address preservation, and scans public-renderable HTML/PHP/JS/JSON sources for prohibited public pricing and unsafe exposure of membership prices.

## Important data boundaries

- Public profile and VIP output is not equivalent to profile import. The targeted importer does not invent consent, age, identity, image release or availability evidence.
- Public pricing remains private. The five payment methods remain preferences only; no payment processor or card-data collection is claimed.
- Legacy member accounts and some legacy private-gallery files remain separate from the newer SQL-backed admin identity and private-media workflows.
- Owner/legal decisions remain required for retention periods, privacy erasure, legal operator details, consent language and third-party disclosures.
- Real integration credentials and encryption keys are host-private; they must not be stored in Git or included in public release archives.

## Remaining engineering and acceptance work

- Complete reviewed translation coverage across all static routes and all navigation/footer strings.
- Richer block-specific homepage and page CMS layouts, page duplication/lifecycle and full editorial author/reviewer workflow.
- Provider-specific WhatsApp/SMS delivery, inbound webhook verification and external-channel history.
- Gallery share links and reviewed migration of legacy shared-gallery files to profile-specific SQL grants.
- Approved privacy erasure and retention execution, with a data map, legal policy, dual approval and audit evidence.
- Advanced analytics attribution/cohorts/scheduled reports and Google Search Console integration.
- Strict CSP design, broader anomaly detection and independent penetration/ASVS assessment.
- HostSailor verification of database CRUD/transactions, mail, Cron Jobs, extensions, storage permissions, Apache/LiteSpeed rules, browser/mobile/accessibility/performance and backup restoration.

These are explicit remaining items, not claimed as complete by repository CI. A successful merge does not deploy to staging or production.
