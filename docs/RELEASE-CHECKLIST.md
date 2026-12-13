# Velora Privé — Current Release Acceptance Checklist

Use this checklist against the exact reviewed commit deployed to **staging**. A merged GitHub branch is not a cPanel deployment. Production remains untouched until staging evidence, rollback readiness and the owner's explicit approval are recorded.

## 1. Owner-approved content and preservation

- [ ] Preserve all five existing booking payment preferences: Cryptocurrency, Visa/Mastercard, Bank Transfer, Zelle and PayPal.
- [ ] Preserve all five existing membership payment preferences and footer payment marks.
- [ ] Keep the current approved published address unchanged unless the owner explicitly approves a new public value through Business Identity.
- [ ] Keep public numeric prices/rates absent. Do not expose administrator-only plan amounts, payment credentials or private quote data.
- [ ] Do not invent profiles, age evidence, consent, photo rights, availability, locations, coverage, testimonials, legal identity or operating addresses.
- [ ] Preserve existing public URLs, redirects, canonical URLs, SEO metadata, profile folders, media, database records and member data.
- [ ] Do not delete legacy compatibility files, source snapshots or private storage during the architecture migration without a separately verified migration/rollback plan.

## 2. cPanel staging preparation (no Terminal/SSH required)

- [ ] Confirm the staging domain document root in cPanel and keep production isolated.
- [ ] Back up staging files, database, private member data, encryption keys and private media. Verify that the backup can be restored to a separate test location.
- [ ] Confirm PHP 8.5 or 8.6; PHP 8.4 is an acceptable fallback while security-supported. Verify `pdo_mysql`, DOM/XML (`DOMDocument`/`DOMXPath`), `simplexml`, `fileinfo`, GD/WebP, `sodium`, `zip`/`ZipArchive`, `zlib`, `openssl` and `curl`. DOM/XML, GD/WebP, Sodium and ZipArchive are required for core CMS/profile rendering, image processing and encrypted file backup/restore; cURL/SimpleXML support the SEO crawler and network integrations.
- [ ] Confirm Apache/LiteSpeed honors .htaccess, mod_rewrite and mod_headers; confirm HTTPS and clean URLs.
- [ ] Upload the reviewed source archive using cPanel File Manager, including hidden files. Do not overwrite populated velora-private/.env, encryption keys, member records or private uploads.
- [ ] Record the exact Git commit SHA uploaded to staging.

## 3. Private configuration

- [ ] Keep configuration inside the project's velora-private/ directory.
- [ ] Set velora-private/ to 0700 and populated .env to 0600 where the host supports Unix permissions.
- [ ] Copy velora-private/.env.example to velora-private/.env; set staging-specific VELORA_APP_ENV=staging, the staging origin and staging database credentials.
- [ ] Set absolute private media and backup paths outside the public document root, owned by the cPanel account and restricted to that account.
- [ ] Before entering secrets, verify /velora-private/, /velora-private/.env, /velora-private/.env.example, /velora-private/database.php and other private config URLs return 403 or 404 with no directory listing.
- [ ] Use unique one-time Super Admin setup credentials; create the first Super Admin over HTTPS and remove the setup secret immediately afterward.
- [ ] Preserve existing MFA and backup-encryption keys exactly. Do not generate replacement keys for active data. Keep recoverable offline copies.
- [ ] Never commit, email, paste into chat, or include populated secrets in a deployment ZIP.

## 4. Database installation and upgrade safety

- [ ] Create a separate staging database and least-privilege database user in cPanel.
- [ ] For a fresh empty database only, import database/database.sql once through phpMyAdmin. It contains the baseline schema, seed data and migrations 001–044 with checksums.
- [ ] Never import database/database.sql over a populated database.
- [ ] For an existing database, take and verify a backup first; inspect schema_migrations; compare every recorded version/checksum with repository migrations; apply only genuinely pending migrations in numeric order.
- [ ] Confirm the 001–044 consolidated bundle and exact SHA-256 registrations are intact; on existing databases apply only the migrations not already recorded, in dependency order; versions 036–044 add model badges, reviewed homepage translation snapshots, responsive navigation, legacy gallery reconciliation, CSP report-only diagnostics, independent homepage VIP curation, the global country directory and combined model evidence upload.
- [ ] Use the authenticated Super Admin migration manager for supported pending migrations, one at a time, with required backup and MFA confirmation. phpMyAdmin remains the cPanel recovery/inspection tool.
- [ ] Migration 006 contains non-idempotent ALTER statements and is intentionally blocked in the browser runner. After any partial failure, inspect the actual schema before deciding whether manual repair or history reconciliation is appropriate; never blindly rerun it.
- [ ] For the historical migration 018 checksum discrepancy, inspect the actual three affected table definitions before reconciling migration history. Do not change a checksum merely to silence a warning.
- [ ] Verify the migration registry, expected tables, indexes, foreign keys, seed roles, languages and payment preferences.
- [ ] Test database outage, duplicate submissions, concurrent edits, rollback and restoration on staging.
- [ ] Keep staging and production credentials/data separate. Do not use the fresh-install bundle as an upgrade script.

## 5. Public routes, model catalogue and VIP preservation

- [ ] Confirm all 35 existing model profile routes/folders remain available to the importer and route resolver.
- [ ] Preserve the original 24 curated directory cards unless the owner approves a specific change.
- [ ] Preserve the twelve owner-selected VIP homepage profiles: Angel, Anna, Chloe, Ella, Emily, Emma, Jenny, Lizzy, Monica, Nicole, Nina and Tina.
- [ ] Verify the Super Admin can independently add/remove VIP profiles and reorder the VIP section without changing generic directory-featured ordering or directory visibility. Only fully published and safeguarded profiles may appear.
- [ ] Treat the twelve VIP cards, 24 directory cards and 35 profile routes as separate sets. Do not automatically publish every profile or add all profiles to curated lists.
- [ ] Run only the targeted 12-profile VIP refresh when that is the intended operation; do not substitute a full catalogue refresh.
- [ ] Compare imported profile counts, source snapshots, photo associations, route slugs and owner-edited exclusions before and after import.
- [ ] A profile must not become public until its publication state, verified numeric age of at least 18, written publication consent, image-release scope, active approved public photo, safeguarding evidence and reviewed availability satisfy the current publication gates.
- [ ] Verify withdrawal/takedown behavior and confirm removed owner content is not restored by a later importer run.
- [ ] Preserve private galleries and member records; do not migrate legacy shared gallery assets into member grants without a reviewed mapping and backup.

## 6. Super Admin, CMS and business identity

- [ ] Verify Super Admin login, password change, MFA enrollment/challenge, session expiry/revocation, CSRF checks, rate limits and role/permission boundaries.
- [ ] Verify homepage editor draft, preview, reorder, scheduling where configured, publish and revision restore without altering unrelated sections.
- [ ] Verify route/page previews, page lifecycle, section rendering, SEO fields, theme selection and mobile/desktop rendering.
- [ ] Verify homepage translations in each enabled locale: draft, independent MFA review, separate MFA publication, fallback, and no publication of an unpublished parent section.
- [ ] Verify desktop and mobile primary menus independently, header utility links, each footer column, translated menu labels and fallback to the original menus when custom locations are empty.
- [ ] Confirm CSP report-only headers are active, reports are privacy-minimized and reviewed, and no enforcing CSP is enabled until all inline/third-party dependencies and browser routes have passed testing.
- [ ] Verify Business Identity drafts for legal/trading names, logo/favicon, registered office, business address, correspondence address and branch addresses.
- [ ] Verify each address is private by default; only explicitly approved fields appear publicly.
- [ ] Verify logo/favicon upload validation, re-encoding, revision history, MFA-protected publishing and rollback-to-draft behavior.
- [ ] Verify the five payment methods and payment marks remain unchanged; do not imply payment processing is integrated.
- [ ] Test author/reviewer/publisher permissions and two-person approval where configured. Do not claim a complete unrestricted visual site builder.

## 7. Security, privacy and data integrity

- [ ] Test unauthenticated admin access, permission boundaries, CSRF rejection, session revocation, password recovery and last-Super-Admin safeguards.
- [ ] Verify direct HTTP denial for private config, database files, logs, backups, source folders and private media.
- [ ] Test upload type/size limits, image re-encoding, quarantine, scan evidence, authorization and path traversal/symlink rejection.
- [ ] Verify private media is outside the document root and private gallery delivery requires the correct grant.
- [ ] Test verified withdrawal/emergency takedown and ensure audit history records sensitive changes without leaking secrets.
- [ ] Review cookie security behind the actual cPanel/proxy setup, rate-limit concurrency/cleanup, CSP compatibility and security headers.
- [ ] Review retention and erasure policy with the legal operator before executing destructive erasure.
- [ ] Record an independent penetration test/ASVS assessment; repository regression tests are not a substitute.

## 8. Forms, email, integrations and scheduled work

- [ ] Submit synthetic contact, booking and membership requests; verify SQL persistence, validation, CSRF, honeypot, throttling and duplicate handling.
- [ ] Confirm booking enquiries are not represented as confirmed bookings; verify profile/resource conflicts, buffers, blackouts and manual confirmation.
- [ ] Confirm no card data, wallet keys, bank credentials or passwords are collected by public forms.
- [ ] Configure owner-controlled mailboxes and test actual PHP mail() delivery, SPF, DKIM, bounce/spam behavior and password-reset messages. Authenticated SMTP is not currently implemented.
- [ ] Configure cPanel Cron Jobs only after confirming each worker path, schedule, permissions, logging and idempotency.
- [ ] Test reminder, scheduled publishing, retention, malware scan and backup workers individually; keep optional workers disabled when host dependencies are absent.
- [ ] Enable ClamAV only if a reachable local daemon/socket is confirmed.
- [ ] Enable S3-compatible replication only after the owner supplies a provider, bucket, region, endpoint and least-privilege credentials; perform a real decrypt/restore rehearsal.
- [ ] Treat WhatsApp/SMS, inbound provider webhooks and Google Search Console as external integrations requiring owner-selected accounts, credentials, verified endpoints and delivery/property tests.

## 9. Localization, SEO, accessibility and performance

- [ ] Verify every public route title, description, canonical URL, robots policy and sitemap entry.
- [ ] Verify /sitemap.php serves valid XML as the canonical sitemap endpoint and /sitemap.xml permanently redirects to it.
- [ ] Verify /robots.txt is served by the environment-aware PHP policy: staging/development/test are noindex, while production serves the approved production robots policy.
- [ ] Verify staging is noindex and production indexing is enabled only on the production origin.
- [ ] Review translated copy with a human; translation catalog administration does not mean all pages are translated.
- [ ] Verify reciprocal hreflang and translated navigation/footer for each enabled language and route before claiming full localization.
- [ ] Test keyboard-only navigation, focus management, labels, errors, status announcements, contrast, reduced motion and screen-reader names.
- [ ] Test mobile, tablet and desktop layouts and run Lighthouse/Core Web Vitals on staging.
- [ ] Review privacy disclosures for third-party scripts, chat, translation or analytics integrations.

## 10. Final release and rollback approval

- [ ] All GitHub Actions checks pass on the exact release-candidate commit.
- [ ] Fresh-install database integration passes; existing-database upgrade is separately verified on a restored staging copy.
- [ ] Staging browser smoke tests, security checks, email tests, scheduled jobs and backup/restore rehearsal pass.
- [ ] Legal operator details, privacy notices, address-publication choices, retention periods and profile evidence are owner-approved.
- [ ] All remaining findings are closed or explicitly accepted with an owner and mitigation.
- [ ] The owner reviews the exact PR diff and authorizes merge.
- [ ] The owner separately authorizes production deployment.
- [ ] The rollback package contains matching files and database backup; post-deployment smoke tests are ready.

**Release status:** Not ready until the staging, security, data, legal/content, backup and owner-approval gates above have evidence. CI passing and a merged main branch do not prove deployment readiness.
