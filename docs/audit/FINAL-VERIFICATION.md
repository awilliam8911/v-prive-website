# Historical Verification Snapshot — Velora Privé (10 December 2026)

> **Historical snapshot only.** This report describes the PR #14 / 892-path state and is superseded by [Phase 04 — current repository inventory](PHASE-04-FORENSIC-INVENTORY.md), [Phase 05 — ZIP-backed file audit](PHASE-05-ZIP-BACKED-FILE-AUDIT.md), the current [security audit](../security/SECURITY-AUDIT.md) and [release checklist](../RELEASE-CHECKLIST.md). Do not use its PR count, migration count, file count or CI run as current release evidence. Current main baseline: `d92787cf44276388968f8afbb78b8caad8b68e7c`; 34 PRs, 30 merged, 4 superseded closed, zero open.

**Source status:** Code-completion tranche merged to `main`; latest main CI passed.  
**Code-completion merge commit:** `f958f1331d433c84155d5bbb0ac9a1857f66dac1`  
**Latest verified main snapshot:** `6acc6cf58b3fbcf0dca4f918f88f327b6d36582a`  
**Code-completion PR:** [#14](https://github.com/awilliam8911/v-prive-website/pull/14) — merged (squash).  
**Earlier twelve-profile remediation:** PR #13 — merged.  
**Open pull requests:** 0.  
**Main CI:** [Run 48461667617](https://github.com/awilliam8911/v-prive-website/actions/runs/48461667617) — success on PHP 8.3, 8.4, 8.5 and 8.6.

This is repository/source verification, not a production-readiness certificate or evidence that HostSailor staging has been deployed or accepted.

## Repository inventory and automated verification

The merged repository contains **892 tracked paths**, including:
- 175 PHP files
- 14 JavaScript files
- 92 HTML files
- 55 PHP regression tests
- 29 numbered SQL migrations

The CI workflow:
- PHP syntax-lints every PHP file.
- Checks JavaScript syntax for the asset scripts.
- Runs the full regression suite, including profile publication/withdrawal gates, booking capacity and safeguarding eligibility, webhook delivery, encrypted remote backup, ClamAV integration, SEO crawling, MFA policy, dual approvals, localized routes, analytics consent and safeguarding expiry/takedown.
- Runs the project data/content validator, which parses repository JSON data, checks payment-method and address preservation, scans public-renderable HTML/PHP/JS/JSON for public pricing leakage and verifies protected Apache directives.
- Passed on PHP 8.3, 8.4, 8.5 and 8.6 at the main merge commit.

PHP 8.5 or 8.6 is recommended for deployment. PHP 8.4 is an acceptable supported fallback. Do not deploy on PHP 8.1.

## Merged implementation

### Twelve requested VIP profiles
The homepage VIP source includes exactly these twelve owner-selected names: Angel, Anna, Chloe, Ella, Emily, Emma, Jenny, Lizzy, Monica, Nicole, Nina and Tina. The targeted importer refreshes only those twelve profiles and their photo associations; it preserves existing profile attributes, consent, age, availability and publication status and does not overwrite unrelated profiles.

Public profile routes, directory results, homepage VIP cards, sitemap entries and booking assignment fail closed unless the SQL profile is published, consent is confirmed, adult age is numerically evidenced, availability is reviewed, an active public photo exists, and the four current clean/verified safeguarding evidence classes (identity, age, written consent and image release) are present with the required public scope. A verified withdrawal triggers non-destructive takedown across public and member routes, revokes member grants and withdraws gallery items. The scheduled reconciliation worker expires evidence/grants using owner-entered dates. No evidence, consent or age data is fabricated.

### Platform code tranche (migrations 021–029)
- Signed outbound webhook outbox with encrypted endpoint secrets, SSRF-resistant HTTPS delivery, HMAC signatures and bounded retries.
- Libsodium-encrypted database/file backups and optional S3-compatible SigV4 off-site replication.
- Optional ClamAV private-media scanning with fail-closed unavailable status and manual scan fallback.
- Booking service concurrency, staff/room/vehicle/equipment resources, buffer windows and blackout rules.
- Internal SEO crawl diagnostics for HTTP status, title, description, canonical and duplicate-title issues.
- Central mandatory administrator MFA with restricted enrollment and two-person MFA-gated approval for central MFA policy and Super Admin role/status changes.
- Localized CMS page/section routes and published sitemap alternates.
- Safeguarding expiry/review reconciliation and verified-withdrawal emergency takedown.
- UTC-consistent journal publication and complete-translation sitemap alternates.

### Preserved project requirements
- Original classic design remains the default; optional themes do not replace it.
- All five payment methods remain: Cryptocurrency, Visa/Mastercard, Bank Transfer, Zelle and PayPal.
- The approved business address remains intact.
- Public pricing remains private.
- No production deployment or live payment processing is claimed.

## Remaining implementation and external acceptance items

The source is substantially more complete, but it is not honest to describe every product requirement as 100% complete. The remaining items are documented in `docs/audit/SUPER-ADMIN-BLUEPRINT-STATUS.md` and `docs/security/SECURITY-AUDIT.md`. They include:
- Richer homepage/page CMS block layouts, page duplication/lifecycle and full editorial author/reviewer workflow.
- Complete reviewed translations across all static routes and navigation/footer, plus reciprocal hreflang coverage on every dynamic route.
- Provider-specific WhatsApp/SMS delivery, inbound webhook verification and external-channel history.
- Gallery share links and reviewed migration of legacy shared-gallery files to profile-specific grants.
- Owner/legal-approved privacy erasure and retention execution. Destructive deletion must not be invented without an approved data map, retention schedule and exception rules.
- Advanced analytics attribution/cohorts/scheduled reporting and Google Search Console OAuth/API integration.
- Strict CSP rollout, broader anomaly detection and an independent penetration test/full ASVS assessment.
- External provider credentials and host capabilities: ClamAV daemon, S3-compatible bucket/lifecycle, mail transport and PHP CLI Cron Jobs.

These are explicit remaining product, provider, policy or independent-assurance tasks—not fake success states.

## HostSailor staging acceptance required

No cPanel or staging runtime was accessed by this source audit. The following must be tested on staging before production:

1. Back up staging files and database. In phpMyAdmin inspect `schema_migrations` and apply only missing migrations 002–029 in order. Never blindly rerun migration 006 or edit a migration whose checksum is recorded.
2. Use cPanel File Manager to configure `velora-private/`, database config, MFA/webhook/backup encryption keys, private media and backup directories with restrictive permissions. Real secrets remain outside Git and the public document root.
3. Select PHP 8.5/8.6 in MultiPHP Manager where available; verify PDO MySQL, cURL, sodium, DOM, SimpleXML, fileinfo, GD and ZipArchive as required by enabled features.
4. Verify real SQL CRUD, permission denials, transaction rollback and concurrent booking behavior.
5. Test mail delivery, sender/reply-to, SPF/DKIM and consent-gated reminder delivery.
6. Use cPanel Cron Jobs only after HostSailor confirms the PHP CLI path. Schedule only configured workers; keep provider-dependent workers disabled until credentials and host support are verified.
7. Verify Apache/LiteSpeed rewrites, HTTPS/HSTS headers, private path denial, secure file delivery, browser console/network, desktop/tablet/mobile, accessibility and measured performance.
8. Restore database and file backups into a separate staging environment and document the recovery result.
9. Owner must verify each profile's identity, adult status, consent, image rights, publication scope, availability and service coverage. Legal operator details, privacy disclosures and retention policies require owner/legal confirmation.

## Release decision

- **Repository main:** merged; CI green.
- **Open PRs:** none.
- **HostSailor staging:** not yet accepted by this audit.
- **Production:** not approved by this audit.
- **Deployment:** a merge to `main` does not upload or deploy files to HostSailor.
