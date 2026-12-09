# Remediation Tracker

> **Current status (9 December 2026):** The historical tracker below records earlier audit phases and must not be read as the current source inventory. The authoritative release-candidate status is in docs/audit/SUPER-ADMIN-BLUEPRINT-STATUS.md and docs/audit/FINAL-VERIFICATION.md. Current candidate: audit/full-implementation-remediation. CI run 48308958530 passed PHP 8.1/8.4/8.5 on source commit 1f1663c894d0ecb461e54955d05ef8b7092ce093. HostSailor staging acceptance remains open.

| Current gate | Status | Evidence / next action |
|---|---|---|
| 20 SQL migrations and core Super Admin modules | Implemented in source | Apply/reconcile migrations 002–020 in a backed-up staging database; never blindly rerun migration 006 |
| Twelve named VIP profiles | Implemented in release candidate | Exact names/routes/booking links/image paths pass repository tests; visually verify the photographs and consent before public launch |
| Homepage builder | Enhanced in source | UTC scheduling, revisions/comparison and accessible drag/keyboard ordering pass CI; staging browser verification remains |
| Super Admin operational queues | Implemented in source | Permission-filtered attention counts for privacy, security, safeguarding, booking, publishing and backups pass CI |
| PHP/JavaScript/project-data checks | Passed | CI run 48307094950 passed on PHP 8.1, 8.4 and 8.5 |
| Remaining product gaps | Open / provider-dependent | See current blueprint status for full list: advanced previews, full locale coverage, external messaging, malware scanning, privacy erasure/retention, mandatory MFA, advanced analytics/SEO and encrypted off-site backups |
| HostSailor acceptance | Blocked pending operator tests | phpMyAdmin migrations, private storage permissions, mail/DNS, Cron Jobs, browser/accessibility/performance, restore rehearsal |
| Owner/legal verification | Requires owner input | Profile identity/age/consent/image rights, coverage/availability, legal operator and privacy/retention details |


Baseline: `main@4d50615c85c56ac36c93b924640869688c2773a1`  
Working branch: `audit/remediation`

| ID | Priority | Finding | Status | Next action / evidence required |
|---|---|---|---|---|
| BASE-001 | P1 | Locations are country-only; no city/profile relationships | Partially remediated | SQL-backed country and city management plus public consented profile links added; owner-supplied city/profile associations and staging verification still required |
| BASE-002 | P1 | All 237 countries are Coming Soon | Owner input | Operator must identify actual serviceable destinations; do not set Available without verification |
| BASE-003 | P1 | All 24 profile metadata records are blank | Owner input | Business must supply approved location and availability data; do not invent profile details |
| BASE-004 | P1 | Language support relies partly on a Google Translate proxy, not a first-party complete translation catalog | Open | First-party catalogs, full UI coverage, preference persistence, translated routes/SEO and reviewed legal translations remain outstanding |
| BASE-005 | — | Existing payment methods and presentation | Owner decision recorded | Preserve all five existing methods and current payment presentation exactly; no removal or rewrite authorised |
| BASE-006 | — | Published address | Owner decision recorded | Preserve the currently published address exactly; no replacement or removal authorised |
| BASE-007 | P1 | Initial admin setup and secret handling | Partially remediated | SQL Super Admin setup uses `VELORA_ADMIN_SETUP_KEY` or project-local `velora-private/admin-setup.php`; remove the one-time file after provisioning. Legacy member setup remains separate |
| BASE-008 | P2 | Security headers lack repository-level CSP/HSTS | Open | Review inline scripts, external assets, HTTPS and host configuration before deploying compatible headers |
| BASE-009 | P3 | 23.47 MB sanitized ZIP committed alongside extracted site | Removed from main and remediation | `well-known-sanitized.zip` is absent from both trees. Main deletion commit: `199ddbaf9188cf218a74dac7386d7c434350ec8b`; extracted site files remain |
| BASE-010 | P0 | Live site/runtime cannot currently be reached from audit environment | Blocked | Both production and staging URLs were inaccessible to the available browser inspection tool; owner/host-side browser verification is required |
| QA-001 | P1 | Baseline had no test suite or CI workflow | CI passing; staging open | Run `48022855353` passed both PHP 8.4 and 8.5 with all 21 configured regression tests. Live MySQL, browser, accessibility, performance and backup/restore checks remain open |

## Rules

- An item is not complete merely because code was changed.
- Attach reproduction and test evidence before closing behavioural findings.
- Owner-input items remain blockers until confirmed by the business.
- Production deployment and live data changes are outside the current authorisation.


## Completed remediation commits

- Fail-closed member account storage: malformed/unreadable JSON and malformed records now raise an error instead of being silently treated as an empty account store. This prevents a corrupted account file from being mistaken for a fresh installation during first-admin setup.
- Location status support: added **Requires Confirmation** to server validation, administrator controls, and frontend status styling. Existing country records were not reclassified.
- CI and regression checks: added `.github/workflows/project-checks.yml` and `scripts/validate_project.py` to check PHP/JavaScript syntax, JSON data, the five payment methods, and the published address.

- Form return URLs: the mail handler now rejects protocol-relative paths beginning with `//`, preventing a crafted form `return_to` value from redirecting visitors off-site.
- Login rate-limit state: stale and malformed entries are pruned, the rate-limit file is read/written under an exclusive lock, and malformed/unreadable state fails closed. A regression test covers stale timestamp and key cleanup.

- Location directory status class generation now strips non-alphanumeric characters before composing CSS classes, so unexpected status text cannot inject attributes into the class string.
- Mobile navigation now exposes dialog semantics while open, traps keyboard focus within the menu, and closes on Escape while returning focus to the opener.

- Added dedicated form-redirect regression tests covering accepted same-site paths and rejected protocol-relative/external destinations.
- Added a Phase 01 remediation report and a staging/production release checklist. The checklist explicitly preserves the existing payment methods and address.


## Follow-up from 2026-12-08

- `includes/member-config.php` now reads `VELORA_SETUP_KEY` and `VELORA_PRIVATE_DIR` from the hosting environment. If the setup key is absent, the placeholder still disables first-admin setup. No live secrets were created or committed.
- The SQL setup supports a project-local protected `velora-private/` directory, matching the owner's hosting preference. Environment variables remain optional overrides; the host operator must verify 0600/0700 permissions and direct URL denial.
- Current PR head requires a fresh CI run. GitHub Actions run `47899819370` for prior head `35417ef` concluded `startup_failure`; a retry request was rejected by GitHub with HTTP 403. No test failure was reported by that run because the runner did not start.
- External blockers remain: verified coverage/profile source data, reviewed translations, hosting environment, mail/DNS verification, browser/accessibility/performance testing, and owner approval. Do not infer or fabricate these values.


## Database foundation update — 2026-12-08

- Added `database/schema.sql` and matching versioned `database/migrations/001_initial_schema.sql` with relational tables for RBAC, content, profiles, countries/cities, services, media, memberships, enquiries, translations, SEO, settings, sessions, audit and backup metadata.
- Added `database/seed.sql` for baseline roles/permissions, English/French/German/Spanish/Portuguese and all five existing payment preference methods.
- Added a PDO bootstrap with native prepared statements and private configuration loading, plus a CLI migration runner and cPanel/phpMyAdmin installation instructions.
- Added a schema regression test to CI.
- Partial integration now exists: public forms persist enquiries and membership applications to SQL; public locations read SQL with JSON fallback; booking services can read published SQL service records. The legacy member JSON store and most static HTML/profile content remain unchanged. Admin modules are implemented for services, enquiries, destinations, cities, profile-location associations, profiles, users/roles, public media, memberships, audit history and system health. Password reset, MFA, private media, page/content CMS, translation manager, SEO manager, city/profile associations, live MySQL execution, backup/restore and staging browser tests remain open. The documented phpMyAdmin installation is the current no-shell setup path.
- The initial schema intentionally contains no invented profile, testimonial, customer or enquiry rows. Existing approved address and payment methods remain protected by CI checks.


## Super Admin foundation update — 2026-12-08

- Added dedicated `/admin/login.php`, `/admin/logout.php`, `/admin/setup.php` and an authenticated overview at `/admin/`.
- Initial setup requires HTTPS, a host-only `VELORA_ADMIN_SETUP_KEY` (32+ characters), an empty admin table, a 14+ character password, CSRF token and a per-IP setup attempt throttle. A locked installation-state row serializes first-account creation. Setup returns HTTP 410 after the first admin is provisioned.
- Added database-backed password verification, session ID regeneration, strict/HTTP-only/SameSite cookies, idle expiry, session revocation, login throttling, audit events and server-side role/permission evaluation.
- The Super Admin seed role receives the permission catalogue. Other roles start with no grants (least privilege).
- Remaining security work: password reset, optional TOTP MFA, sensitive-change approval, sensitive-change approval, full endpoint-level authorization tests and concurrent transaction verification on the HostSailor database.
- Dashboard now links only to permission-gated modules that have handlers. It reports live counts and does not fabricate operational records.


## Full completion audit — 2026-12-08

The original master execution directive in the project Library is the acceptance baseline. The following gaps remain open until implemented and evidenced:

- **Public UX/UI:** route-by-route review of homepage, services, directory, profile details, locations, booking, membership, contact, member pages, FAQ, journal and legal pages; responsive browser checks and consistent design system still required.
- **Administration UX:** responsive shared admin styling and permission-gated modules now exist for services, enquiries, destinations, profiles, users/roles, public media, memberships, audit history and system health. Remaining modules and visual/browser verification are still required.
- **Database cutover:** enquiry and membership forms, country directory, booking service selector and admin modules are partially integrated with SQL. Static page/profile content and legacy member JSON remain. No staging MySQL migration, backup/restore or full CRUD test is evidenced.
- **Internationalisation:** the five-language selector is not proof of complete translation. First-party locale catalogs, complete UI coverage, persisted language preference, translated route/SEO metadata, reviewed contractual translations and RTL readiness remain open.
- **Locations and profiles:** all destination availability and profile-location metadata require owner-verified source data. Do not publish inferred availability or create synthetic records.
- **Security operations:** password recovery, MFA option, admin/role management, last-Super-Admin protection, session monitoring, sensitive-operation approvals, upload hardening review and endpoint-level authorisation tests remain open.
- **Legal and privacy:** business identity, jurisdiction, data retention, actual communication providers, profile consent/authorisation and legal terms require owner evidence and/or professional review.
- **Performance and SEO:** record field/lab measurements for LCP, INP and CLS, review metadata/canonicals/hreflang/sitemaps/structured data, and fix only evidence-backed issues.
- **Staging verification:** live browser/console/network checks, real MySQL connectivity, mail delivery, backup/restore, responsive and accessibility verification are not accessible from the repository CI environment and remain required on the HostSailor staging site.

### CI runtime correction

- The project workflow previously linted against PHP 8.1, which is end-of-life. The workflow now runs the existing syntax, regression and project-data checks on PHP 8.4 and 8.5. GitHub Actions run `48007975902` completed successfully on both PHP 8.4 and PHP 8.5. Both jobs passed PHP lint, JavaScript syntax checks, member-storage tests, form-redirect tests, schema regression tests and JSON/protected-content validation. This is CI evidence only; it does not replace staging database, browser, accessibility or end-to-end verification.

### Admin interface change

- Added `assets/theme/admin.css` with responsive dark-neutral/champagne design tokens, focus states, accessible form sizing, mobile layouts, notices and dashboard metric cards.
- Applied the shared admin stylesheet and semantic layout to `admin/login.php`, `admin/setup.php` and `admin/index.php`.
- The dashboard continues to label missing CRUD modules honestly and does not create fake management controls or operational records.
- Visual verification on the actual staging host is still required.


## Services administration module — 2026-12-08

- Added /admin/services.php with server-side services.manage permission enforcement, CSRF validation, prepared statements, slug validation, optional category association, draft/published/archived status, sort order, and audit events.
- Service records can be created, edited and archived; the module intentionally does not hard-delete records. It does not invent/import existing public service content and does not automatically alter static public pages.
- Added a permission-aware dashboard entry and responsive table/form styling.
- Validation still required: PHP 8.4/8.5 CI on the new commit, staging database CRUD smoke test, permission-denial test using a non-privileged account, and visual mobile/desktop review.
- Removed the 23.47 MB well-known-sanitized.zip legacy archive from both `main` and the remediation branch. Extracted website files remain unchanged.


## Enquiries administration module — 2026-12-08

- Added /admin/enquiries.php with separate enquiries.read and enquiries.manage permission checks.
- Permitted staff can review recent enquiry details and filter by status. Staff with manage permission can update the workflow status and add private internal notes.
- Uses prepared statements, CSRF validation, escaped output, audit events and bounded result sets. The screen does not send email, confirm bookings, delete enquiries or claim availability.
- Added static security/privacy regression checks to CI.
- Staging verification remains required for actual DB access, permission-denial cases, responsive rendering and a controlled enquiry test using an owner-approved test record.


## Destination administration and SQL directory cutover — 2026-12-08

- Added `/admin/locations.php` with separate `locations.read` and `locations.manage` permissions, CSRF validation, prepared statements, transactional import, audit events and an explicit verification confirmation before a destination can be set to Available.
- Added a one-time import of the existing 237-country JSON directory. Country names are resolved by the browser's built-in `Intl.DisplayNames`; the source directory contains 237 unique codes, all currently marked Coming Soon. No availability has been promoted or inferred.
- The import is permitted only when the SQL countries table is empty, so it cannot overwrite later database-managed status changes.
- Added `locations-data.php` as the public directory source: it serves published SQL country rows when present and falls back to the existing JSON file if the database is unavailable or the table is empty.
- Updated the public location script to use the endpoint and redirected the legacy member-area JSON editor to the permission-protected SQL administration page.
- Added destination import/verification/public-fallback regression checks.
- Still required: run the one-time import on staging after SQL migration, verify public directory parity, test permission denial, and confirm location changes on mobile/desktop. City-level records and profile-to-location relationships remain unpopulated until supplied and verified.


## Profile administration module — 2026-12-08

- Added `/admin/profiles.php` with `profiles.manage` permission enforcement, CSRF validation, prepared statements, escaped output and audit events.
- Supports draft/published/archived records, availability status, biography, sort order and featured flag. Archiving is non-destructive; no hard-delete path is provided.
- Publication is blocked unless the administrator confirms documented adult (18+) status and written publication consent, supplies an age-status statement, and explicitly selects an availability status other than Not Listed.
- No existing profile pages or profile data were automatically imported, and no profile record has been fabricated. Public profile pages are not yet wired to this SQL module; media and destination relationships remain future work.
- Added static consent/persistence regression checks to CI. Staging database and permission tests remain required.


## Administrator management and forced password change — 2026-12-08

- Added `/admin/users.php` for privileged staff to create administrator accounts, assign seeded roles, and activate/suspend/disable other accounts. All changes are CSRF-protected, server-authorized, prepared-statement based and audited.
- New administrator accounts must change the initial password before accessing the dashboard. Added `/admin/change-password.php`; the change verifies the current password, requires a 14-character minimum, updates the hash and revokes all existing sessions for that account.
- Added protection against suspending or demoting the last active Super Admin. A Super Admin role cannot be assigned by a non-Super-Admin. Role changes clear prior individual permission overrides to avoid stale privileges.
- Self-modification is disallowed in the staff manager. Accounts are suspended/disabled rather than hard-deleted.
- Added static regression checks to CI. Staging verification is still needed for transaction locking/concurrency, actual role authorization, session revocation and browser flows. Password reset by email and MFA remain outstanding; no mail provider or MFA secret-delivery flow has been verified.


## Administrator roles and public media — 2026-12-08

- Added `/admin/users.php` to create staff accounts, assign seeded roles and suspend/disable accounts with server-side `admins.manage` enforcement, CSRF protection, prepared statements and audit logging.
- New staff must change their initial password before continuing. The forced-change gate applies to protected admin pages and the dashboard. Password changes verify the current password, require 14+ characters, update the hash and revoke all sessions for that account.
- Prevented self-modification and protected the last active Super Admin against demotion or suspension. Role changes clear stale individual permission overrides.
- Added `/admin/media.php` for public image uploads and reversible archival. Uploads are restricted to JPEG/PNG/WebP, MIME and image signatures are checked, file size/dimensions/pixel count are bounded, images are decoded and re-encoded to remove embedded metadata, filenames are randomised, and output is stored under a script-restricted public media directory.
- Private media uploads and delivery remain disabled; this is intentional until an authenticated private asset endpoint and access model are implemented. Media-to-profile/page assignment and deletion/recovery workflows remain open.
- Added administrator and media regression checks to CI. Staging must still verify GD/WebP availability, file permissions, upload limits, script execution denial, session revocation and UI behavior.


## Membership plans and applications — 2026-12-08

- Added `/admin/memberships.php` for plan creation/editing/archival and membership application review/status updates.
- Plan benefits are stored as individual relational records; optional prices/currencies remain blank unless supplied by an authorised operator. No commercial terms or benefits have been invented.
- Application status controls deliberately exclude `active`; approval does not imply payment receipt. Membership activation requires a verified payment or owner-approved activation workflow that is not yet integrated.
- All existing payment methods are displayed read-only. Cryptocurrency, Visa/Mastercard, Bank Transfer, Zelle and PayPal remain in the database seed and are not altered by this module.
- Added static membership/payment preservation checks to CI. Staging CRUD and permissions testing remain required.


## Membership, audit history and system health — 2026-12-08

- Added membership plan management and application review, preserving the five existing payment methods in a read-only panel. The UI cannot activate a membership because there is no verified payment integration.
- Added a searchable, paginated, read-only audit history interface. It omits source IP and sensitive authentication material from display.
- Added a restricted system health overview for PHP runtime, PDO MySQL, fileinfo, GD/WebP support, DB connectivity and media storage readiness. It does not expose credentials or infrastructure paths.
- Added CI regression checks for these modules. Staging still needs real database, hosting extension, upload and browser verification.


## Public booking and profile directory synchronization — 2026-12-08

- Removed a duplicate profile-filter controller from `assets/theme/site.js`; the richer filter/search/sort implementation in `assets/theme/velora-features.js` remains the single controller.
- Removed the second `velora-features.js` include from the booking page, preventing duplicate event handlers and repeated profile requests.
- Replaced the hard-coded 24-name booking profile dropdown with a same-origin fetch of the public `/models/` directory. It derives selectable profile slugs and display names from public profile links, so the booking form no longer silently omits public profile routes or maintains a second stale name list.
- Preserves a requested `?companion=` selection after the public directory loads and shows an honest message if the directory cannot be loaded.
- Corrected the booking minimum-date calculation to use the visitor's local calendar date rather than UTC.
- Added static regression checks. Browser verification is still required to confirm the HostSailor route resolves, the profile list populates, and booking submission retains the selected profile.


## Public form-to-database integration — 2026-12-08

- Corrected the booking selector so published SQL services can appear alongside the existing static fallback options. The submission handler accepts only the existing approved service list or a service currently published in SQL.
- Added `services-data.php`, which returns only published service names and returns an empty catalogue on database errors without exposing internals.
- Updated `send-message.php` to transactionally store contact, booking, comment and membership enquiries in `enquiries`. It also creates a membership application record for membership submissions, stores requested payment-method references, and records booking date/time/duration and any selected SQL profile/service associations where those records exist.
- Existing payment method keys and labels remain unchanged: Cryptocurrency, Visa/Mastercard, Bank Transfer, Zelle and PayPal.
- SQL persistence is now required for a successful submission. If the database insert fails, the visitor receives an unavailable response rather than an untracked email-only success. Email notification is attempted separately; if email delivery fails after SQL persistence, the request remains recorded and the visitor still receives an honest receipt confirmation.
- No booking is auto-confirmed and no payment is processed. Location text is retained in enquiry details; structured country/city IDs remain unavailable because the current public booking form does not collect them.
- Added static regression checks. Real MySQL insert/rollback behavior, mail delivery and the full public form flow still require staging verification.


## Membership application data integrity follow-up — 2026-12-08

- Added idempotent migration `002_membership_requested_plan.sql` to preserve the visitor's selected monthly/annual plan key even when no matching published plan catalogue record exists.
- Updated the membership application insert and admin listing to retain and display that request without inventing a plan, fee or benefit.
- Documented the required migration step and added a schema regression assertion.


### Last Super Admin concurrency hardening

- The role row is now locked with `SELECT ... FOR UPDATE` during administrator role/status changes, serializing concurrent attempts to demote or suspend multiple Super Admin accounts. This reduces the race in which two concurrent operations could otherwise both observe the other account as active.
- The static regression test asserts the role-row lock. A real concurrent transaction test against the HostSailor MySQL/MariaDB version remains outstanding.


## Competitive UX benchmark — 2026-12-08

- Reviewed Dolls & Roses homepage/gallery/destination/companionship pages and XO Love homepage/model directory/membership pages.
- Recorded findings and a Velora-specific implementation direction in `docs/audit/COMPETITIVE-BENCHMARKS.md`.
- Recommended combining Dolls & Roses' discovery depth with XO Love's focused curated presentation and concierge path, while avoiding Dolls' excessive default filter density.
- No competitor copy, images, profiles, testimonials, prices, locations or unsupported privacy/availability claims are to be copied.
- Existing Velora profile filtering, SQL enquiry storage, verified destination associations and membership application foundation should be completed and visually tested rather than replaced with fabricated content.
- Next priorities: progressive directory filters, profile-to-booking continuity, coherent responsive visual audit, CMS/translations, consent-aware media publication and full staging acceptance.


## Translation catalog administration — 2026-12-08

- Added `/admin/translations.php`, permission-gated by the existing `translations.manage` permission.
- Administrators can add and edit catalog keys for enabled languages, search entries, see the default-language source text, and save translated text.
- Saves use prepared statements and a transaction, record a versioned `content_revisions` snapshot, and write an audit event. Output is escaped as text; translation values are not treated as HTML.
- Added a dedicated regression test and PHP 8.4/8.5 CI coverage. Run `48036584167` passed both PHP versions, including the translation catalog regression test.
- **Still open:** public pages do not yet consistently use this catalog, complete first-party translations have not been supplied/reviewed, static HTML and legal text are not translated by this module, and the existing machine-translation fallback remains. This is an admin catalog foundation, not a claim of complete multilingual support.


## Profile directory UX refactor — 2026-12-08

- Replaced two overlapping directory-filter controllers with one controller, avoiding duplicate event handlers and competing card ordering.
- Kept the primary profile search and sort visible while grouping language, gender, service, verified location and availability filters inside an accessible progressive-disclosure panel.
- Added responsive styling, keyboard-visible focus states, live result counts and a clear no-results state. The form remains hidden until JavaScript initializes, so the directory is not left with nonfunctional controls when scripts are unavailable.
- Filtering and dynamic controls use DOM APIs and text nodes rather than injecting HTML.
- Profile cards retain their existing order as the default featured sort. Name and age sorting are optional.
- Profile-to-booking continuity already passes the selected profile slug through the booking URL; the booking selector resolves the slug from the published public directory rather than trusting an arbitrary display name.
- GitHub Actions run `48037391471` passed both PHP 8.4 and PHP 8.5, including JavaScript syntax and the expanded frontend directory regression test.
- **Still open:** verify this UI in desktop/mobile browsers on HostSailor staging, test with keyboard/screen reader, and confirm real owner-approved profile metadata before enabling location/availability filters with live data.


## Administrator password recovery — 2026-12-08

- Added migration 004_admin_password_resets.sql with single-use token records; only SHA-256 token hashes are stored.
- Added HTTPS-only /admin/forgot-password.php and /admin/reset-password.php routes, linked from the admin login page.
- Reset requests use generic responses, the existing hashed email/IP rate limiter, CSRF validation, 256-bit random tokens, 30-minute expiry and invalidation of previous tokens. Reset links are sent through the configured sender only on an allowlisted production/staging host.
- Completing a reset enforces the existing 14-character admin password policy, consumes all outstanding reset tokens, revokes active admin sessions and records an audit event.
- Added regression coverage for token storage, expiry, single use, throttling, CSRF, session revocation and migration fields. GitHub Actions run 48038417061 passed both PHP 8.4 and PHP 8.5.
- Still open: verify migration application and actual email delivery on HostSailor staging; optional TOTP MFA and recovery codes remain outstanding.


## Public contact-channel settings — 2026-12-08

- Added a permission-gated Contact Channels admin screen backed by the existing site_settings table. It manages only approved WhatsApp, Telegram, Instagram, Facebook and LinkedIn links; empty values remain unpublished.
- Server-side validation normalises phone/username values and restricts social URLs to exact HTTPS host allowlists. Writes are transactional and audited.
- Added a public JSON endpoint with a strict allowlist of non-sensitive keys and updated the frontend to consume it, retaining the existing JSON fallback when SQL is unavailable.
- Added malformed-input, exact social-host allowlist, form-name mapping and semantic navigation regression checks; both PHP 8.4 and PHP 8.5 passed in run 48040401336.
- **Still open:** populate only owner-approved contact links and verify the SQL endpoint and navigation links in staging browsers.


### Contact-channel settings verification update

The Contact Channels module and its exact social-host validation, PHP form-name mapping and semantic navigation insertion passed both PHP 8.4 and PHP 8.5 in GitHub Actions run 48040401336 (commit 3764ea3a2940dda1899d0f8af680a6596864e013). The suite includes 24 PHP regression tests. This does not verify HostSailor database behavior or browser rendering.


### Latest full-branch CI verification

GitHub Actions run 48040691455 passed on both PHP 8.4 and PHP 8.5 at branch head a196f127241604155da9e8411caa26490fd84b67. This included the 24 PHP regression tests, JavaScript syntax validation and protected project-data validation. Live HostSailor and browser acceptance remain outstanding.


## Homepage profile-card consistency — 2026-12-08

- Source review found that four curated homepage profile cards contained incorrect image alt text; one card's image link also pointed to a different profile route than its displayed name.
- Corrected the four alt attributes to match the displayed profile names and corrected the Nicole image link to /model/nicole/.
- Added a regression test that checks all four curated cards for matching alt text and profile route slugs.
- GitHub Actions run 48041134461 passed both PHP 8.4 and PHP 8.5, including the expanded 25-test suite, JavaScript syntax and project-data validation.
- Browser verification of the homepage remains outstanding.


## SQL member-account migration — 2026-12-08

- Added migration 005_member_accounts.sql with SQL member_accounts and a singleton import marker.
- Member login, account creation and password changes now read/write SQL via the existing PDO connection. Admin accounts remain a separate authentication domain.
- Existing private members.json data is validated, normalised and imported once inside a transaction; password hashes are preserved, a SHA-256 source marker prevents duplicate imports, and the source file is archived as members.json.imported with restrictive permissions. Conflicting SQL/JSON stores or duplicate source/archive files fail closed and require manual reconciliation.
- Member login timestamps are recorded in SQL. The member login-attempt limiter and private gallery storage remain filesystem-backed; member password-reset and private-media administration are still open.
- Added SQL member-account regression coverage and legacy-format compatibility checks. GitHub Actions run 48042454434 passed PHP 8.4 and PHP 8.5 with 26 PHP regression tests, JavaScript syntax and project-data validation.
- **Staging action:** apply migration 005 before deploying this code, then verify legacy import count, archive permissions, member login, password change and fail-closed behavior with the real HostSailor database.


## Current forensic reconciliation — 2026-12-08

- Latest verified branch head: 861568a76470d10668ffd3bbb630fc39fcad3aec.
- Latest completed CI: run 48047071058, success on PHP 8.4 and 8.5; 26 regression test commands per version, plus PHP lint, JavaScript syntax and project-data validation.
- Root Apache regex escaping was corrected and guarded by the project validator. Host-side rewrite and dotfile-denial checks remain open.
- Administrator password recovery, page CMS, SEO metadata management, translation catalog administration and administrator session review/revocation are implemented in source. Their actual database/email/browser behavior remains subject to staging acceptance. The public first-party translation runtime and translated route coverage are still incomplete.
- PR #1 remains draft/unmerged and GitHub reports it as not mergeable. The branch is diverged from current main (537 ahead, 7 behind); reconcile history before merge.
- Current main still contains textual membership price-on-request labels; the remediation branch removes those labels. Numeric public pricing checks pass in CI, but the live deployment has not been inspected.
- Do not treat older entries in this tracker that say password recovery, page CMS, translation administration or SEO administration are wholly unimplemented as current status; those entries record earlier checkpoints. The remaining blockers are staging verification and the explicitly listed unfinished workflows.
