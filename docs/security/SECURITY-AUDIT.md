# Velora Privé — Source Security Review

**Review date:** 11 December 2026  
**Reviewed main baseline:** `d92787cf44276388968f8afbb78b8caad8b68e7c` (PR #34)  
**Scope:** Repository-level source review and regression coverage.  
**Status:** Source controls improved; live-host acceptance, independent penetration testing and full ASVS verification remain outstanding.

## Method and limitations

This review covers the PHP application, SQL migrations, Apache rewrite/security configuration, admin authentication and authorization, public endpoints, upload/private-media flows, background workers, client-side runtime and regression tests. OWASP ASVS 5.0.0 is used as a verification reference. This document is not an ASVS certification, penetration-test report, legal opinion or proof of HostSailor runtime configuration. No destructive testing or tests against customer data were performed.

## Implemented source controls

### Identity, sessions and authorization
- SQL-backed administrator identities, password hashing/rehashing, forced first-login password change, password reset using hashed single-use expiring tokens, login throttling, session ID regeneration, strict/HTTP-only/SameSite cookies, idle expiry and database-backed session revocation.
- Server-side permission checks on administration modules, CSRF validation on privileged writes, prepared SQL statements, output escaping and audit events.
- Optional TOTP MFA with encrypted secret storage, replay-counter protection and single-use recovery codes.
- Migration 027 adds central mandatory-MFA policy and a restricted first-login enrollment path. It is disabled by default to avoid accidental lockout; a Super Admin with MFA must request a policy change.
- Migration 028 adds independent MFA-enrolled two-person approval for central MFA policy changes and Super Admin role/status changes. The requester cannot approve their own request; payload integrity hashes and target binding are checked; requests expire after 48 hours. The one-time second-Super-Admin bootstrap requires both the existing Super Admin and target account to have MFA.
- The approval workflow does not yet cover every destructive operation, including privacy erasure, backup restore and retention deletion.

### Member login throttling
- The separate member-area login limiter serializes read/modify/write operations with an exclusive file lock and fails closed if the state file cannot be read, locked or written.
- It applies a 10-attempt rolling 15-minute threshold to both the source IP and normalized account identifier; account identifiers are stored only as SHA-256 hashes, preventing simple IP rotation from bypassing targeted account throttling.
- The state file is restricted to mode 0600, rejects symlinks, prunes expired entries, caps active buckets at 5,000 and rejects oversized/corrupt state. This remains a single-host filesystem limiter; horizontally scaled deployments require a shared atomic store.

### Public inputs and data handling
- Public form handlers validate POST, CSRF, honeypot, field constraints and bounded request rates; accepted requests are persisted transactionally before success is reported.
- Public analytics is opt-in, uses an allowlisted event vocabulary and stores aggregate route/event data without customer contact details or full browsing identity.
- Public data endpoints use allowlists, no-store/Vary headers where locale cookies affect responses, and publication/consent/safeguarding gates.
- Public profile routes, directory data, homepage VIP cards and sitemap entries require published state, confirmed consent, numeric adult-age attribute, reviewed availability, an active public photo and four current clean/verified safeguarding evidence classes. Written-consent and image-release scope must explicitly cover the public profile/site/VIP homepage. No evidence is fabricated by importers.
- Payment method labels remain enquiry/payment preferences, not evidence of a live payment gateway. Public pricing remains private.

### Media and storage
- Public images are MIME/signature checked, size/dimension bounded and re-encoded before public storage.
- Restricted media is stored outside the document root with random storage keys, checksum verification, restrictive permissions and access-controlled download routes.
- Private uploads remain quarantined until a clean scan result is recorded. Manual independent-scan evidence is supported. An optional ClamAV worker supports only a host-provided Unix socket or loopback TCP daemon; scan errors result in unavailable status, never clean.
- Member gallery access is profile/member-specific and gated by active grants, clean image state and current consent scope.
- Encrypted database/file backups use libsodium secretstream. Optional S3-compatible replication uses client-side encryption, AWS Signature Version 4, pinned public IPv4, TLS verification and bounded retries. Encryption keys remain host-local and must be backed up separately.

### Network-facing workers and integrations
- Outbound webhook endpoints are disabled by default; secrets are encrypted with a host-local key. Delivery uses HMAC-SHA256 signatures, public IPv4 DNS pinning, TLS verification, HTTPS-only requests, redirects disabled, bounded timeouts and retry limits. Booking event payloads intentionally exclude customer contact details, private notes, private location notes and prices.
- The internal SEO crawler is CLI-only, bounded by page/response/time limits, HTTPS-only, pins requests to a public address, blocks off-origin redirects and parses sitemap/page metadata with network-disabled XML parsing.
- cPanel background workers are CLI-only. They must be scheduled only after the host confirms the PHP CLI path and required extensions.

### HTTPS and trusted reverse proxies
- Direct TLS is determined from the server-provided `HTTPS` flag. The application does not infer HTTPS from arbitrary client headers.
- `X-Forwarded-Proto: https` is honored only when `REMOTE_ADDR` exactly matches an IP listed in `VELORA_TRUSTED_PROXY_IPS`. IPv4 and IPv6 exact addresses are supported; CIDR ranges and hostnames are rejected.
- The allowlist is blank by default. Configure it only after the hosting provider confirms the reverse-proxy source addresses; a misconfigured list can either block secure admin access or cause cookies to be sent without the Secure flag.

### Hosting configuration
- `.htaccess` denies private/system paths and common secret/backup file extensions, disables directory listings, provides clean route rewrites, and emits baseline security headers including conditional HSTS.
- Private configuration files are expected outside public access with restrictive permissions. Real provider credentials, encryption keys and setup secrets must never be committed to Git.

## Remaining findings and required evidence

| ID | Severity | Finding / limitation | Current state | Required next evidence |
|---|---|---|---|---|
| SEC-001 | High | Legacy member identity/storage remains a separate filesystem-backed subsystem | Partially remediated; SQL-backed member workflows exist alongside legacy compatibility | Review migration completeness, private path permissions and direct URL denial on staging |
| SEC-002 | High | Private media, backup and encryption paths depend on real host directory boundaries and permissions | Source guards implemented | Verify 0700 directories, 0600 key/config files, actual outside-document-root placement and secure downloads on HostSailor |
| SEC-003 | Medium | Member login throttling uses local filesystem-backed state | Source hardened: exclusive file locking, fail-closed I/O, 0600 state-file permissions, bounded/pruned state, opaque per-IP and per-account buckets, and regression tests; multi-server deployments still need shared storage | Verify concurrent requests, lock behavior and cleanup under the actual cPanel PHP-FPM/Apache topology; confirm the deployment uses one shared filesystem or move to a shared database/cache limiter before horizontal scaling |
| SEC-004 | Medium | Secure-cookie behavior depends on PHP HTTPS detection at the application server | Source hardened: direct TLS is authoritative; forwarded HTTPS is accepted only from exact owner-configured proxy IPs; all login, session and form-cookie paths use the shared helper | Verify the actual TLS terminator IP, Secure/HttpOnly/SameSite/Path flags and proxy topology on HostSailor; leave the proxy allowlist blank until the source IP is confirmed |
| SEC-005 | Medium | A strict Content Security Policy is not yet deployed | Open | Inventory inline scripts, styles and external assets; design nonce/hash policy and verify on staging before enforcement |
| SEC-006 | Medium | HSTS and Apache/LiteSpeed behavior depend on host configuration | Partially implemented in source | Verify HTTPS-only HSTS response headers, redirects, subdomain policy and direct access denial on staging |
| SEC-007 | Medium | Two-person approval coverage is limited to MFA policy and Super Admin role/status changes | Implemented for allow-listed actions | Extend only after owner-approved workflows for erasure, restore and retention; test with two distinct MFA-enrolled admins |
| SEC-008 | High | Privacy erasure, statutory deadlines and retention execution require approved policies | Not implemented as automatic destructive execution | Owner/legal-approved retention schedule, data map, exception rules, dual approval and tested reversible/irreversible deletion plan |
| SEC-009 | Medium | Consent/evidence expiry and withdrawal need proactive reconciliation | Scheduled CLI reconciliation expires evidence after owner-entered expiry/review dates, expires member grants, hides invalid member galleries and applies verified-withdrawal takedown without deleting files | Verify daily Cron execution and owner-approved renewal notifications/incident process on staging |
| SEC-010 | Medium | Provider-specific WhatsApp/SMS and inbound webhook verification are not configured | Provider-neutral signed outbound webhooks implemented | Choose provider, obtain credentials, approve privacy disclosures, implement provider adapter/signature verification and run sandbox tests |
| SEC-011 | Medium | Automated malware scanning requires HostSailor-provided ClamAV | Optional worker implemented; disabled without daemon config | Confirm daemon availability, signature update policy, cron schedule, quarantine behavior and alert handling |
| SEC-012 | Medium | Remote backup retention and restore depend on external S3-compatible provider configuration | Encrypted off-site replication and bounded retries implemented | Configure provider credentials privately, lifecycle/retention, remote access controls and witnessed restore rehearsal |
| SEC-013 | Medium | SEO Search Console integration and complete dynamic-route server-rendered metadata are not implemented | Internal crawler and sitemap diagnostics implemented | Owner-managed Search Console OAuth/API setup, route metadata review, alt-text audit and live crawl evidence |
| SEC-014 | Medium | Full localized route/navigation/footer coverage requires reviewed translations | Localized CMS routes, page/section translations and published sitemap alternates implemented | Human-reviewed translations, route coverage, translated chrome, reciprocal hreflang and locale-by-locale QA |
| SEC-015 | Medium | No independent penetration test or full ASVS assessment has been performed | Not performed | Independent tester, scoped staging environment, documented threat model and evidence-based ASVS assessment |

## Commercial, privacy and safeguarding boundaries

- Existing payment methods remain visible as configured preferences; the website does not collect card data or claim an integrated payment processor.
- No numeric public pricing, fabricated identity/adult-status evidence, consent, image rights, availability, profile verification or service coverage may be created to make a profile appear publishable.
- Legal operator identity, applicable jurisdiction, privacy notice, retention durations, third-party provider disclosures and consent wording require owner/legal approval.
- A booking enquiry is not a confirmed booking. Availability and service coverage must remain accurately represented.
- Provider integrations must remain disabled until credentials, contracts, data handling and privacy disclosures have been reviewed.

## Release posture

- **Repository checks:** PHP syntax and regression tests run across PHP 8.3, 8.4, 8.5 and 8.6; JavaScript syntax and protected-content validation are also part of CI.
- **HostSailor staging:** not verified by this source review. Database migrations, actual CRUD/transactions, mail, cron, file permissions, Apache/LiteSpeed behavior, browser/mobile/accessibility/performance and restore rehearsal remain operator acceptance tasks.
- **Production:** not approved by this document. A merge to `main` is not a deployment.


## 11 December 2026 release-candidate security addendum

- Privacy retention-policy changes now use the existing 48-hour, payload-bound, MFA-gated two-person approval workflow. The requester cannot approve their own change; the approver re-checks the expected prior policy values under a row lock before updating it.
- CSP diagnostic retention is a 30-day policy that remains disabled by default. Enabling it requires the private VELORA_CSP_HASH_KEY to be configured; no raw client IP, user-agent or query string is persisted.
- The CLI retention worker remains a cPanel Cron Job dependency and has not been exercised on the customer's HostSailor staging account.
- Automated erasure remains intentionally disabled pending documented jurisdiction-specific retention, legal-hold and exemption rules. The privacy request queue prevents erasure requests being marked completed until the verified legal procedure is performed. Backup restoration still requires an independently tested operational runbook and is not represented as dual-approved automation.
- Strict CSP enforcement, independent penetration testing/ASVS review, production secrets, host permissions, mail delivery, cron execution and restore evidence remain release gates.
