# Velora Privé — Master Audit and Remediation Report

 > **Current audit supersedes earlier snapshots below:** 10 December 2026, code-completion candidate `feature/code-completion-program` (PR #14). Historical sections retain their original dates and branch context. Current authoritative implementation gaps and release blockers are recorded in `docs/audit/SUPER-ADMIN-BLUEPRINT-STATUS.md`, `docs/audit/FINAL-VERIFICATION.md`, `docs/security/SECURITY-AUDIT.md` and `docs/PLATFORM-OPERATIONS.md`. The code-completion tranche adds migrations 021–029, outbound webhooks, encrypted remote backups, optional ClamAV, booking capacity, SEO crawling, central MFA, dual approvals, localized CMS routes and safeguarding expiry/withdrawal automation. Latest-head CI is being verified across PHP 8.3–8.6; source checks do not establish HostSailor acceptance.


**Working branch:** `audit/remediation`  
**Pull request:** https://github.com/awilliam8911/v-prive-website/pull/1  
**Baseline:** `main@4d50615c85c56ac36c93b924640869688c2773a1`  
**Report status:** In progress; staging verification blocked

## Executive summary
The starting application was a static HTML/vanilla JavaScript website with PHP endpoints, JSON-backed member records and public metadata, and no relational database or CI regression suite in the baseline. The remediation branch adds a MySQL/MariaDB administration and enquiry foundation, secure Super Admin authentication/RBAC, operational CRUD modules, safer public form handling, SQL-backed country/service endpoints and additional automated checks.

The branch is materially improved, but the project is not complete or production-ready. The production and staging URLs could not be opened from the available browser inspection environment. No real HostSailor database transaction, mail delivery, browser console/network, accessibility, performance, backup/restore or end-to-end verification has been completed. Several major public-content and admin CMS integrations remain outstanding.

## Architecture
- Public site: static HTML routes, vanilla JavaScript and CSS.
- Backend: PHP on Apache/LiteSpeed shared hosting.
- Database: MySQL/MariaDB via PDO for admin identities/RBAC, audit/session records, services, enquiries, membership applications, countries, profiles and media metadata.
- Remaining JSON: public metadata, the original locations fallback and the legacy member account store.
- Legacy member login/private gallery remains filesystem-backed and separate from admin identities.
- No frontend framework or Node build is required.

## Findings and remediation
| ID | Severity | Finding | Status | Evidence / remaining work |
|---|---|---|---|---|
| F-001 | High | Public forms previously emailed without SQL persistence | Partially remediated | Forms now persist enquiries and membership applications transactionally before success receipt; staging MySQL and mail tests remain |
| F-002 | High | Admin initially lacked real operational CRUD | Partially remediated | Services, enquiries, destinations, profiles, admins, public media, memberships, audit and health modules added; remaining CMS modules open |
| F-003 | High | Admin authentication/authorization controls incomplete | Partially remediated | Password hashing, CSRF, sessions, throttling, RBAC, forced password change, last-Super-Admin lock and audit; single-use email reset now implemented, while MFA/sensitive approval remain; session monitoring/revocation UI added |
| F-004 | Medium | Booking profile dropdown maintained a stale hard-coded subset | Fixed in source | Selector now reads public `/models/` directory; browser verification required |
| F-005 | Medium | Duplicate profile filtering and duplicate booking script inclusion | Fixed in source | Single filter controller and one booking feature script include; browser verification required |
| F-006 | High | Location directory lacked SQL integration and city/profile relationships | Partially remediated | 237-country one-time import, SQL public endpoint and JSON fallback; cities/associations require verified data |
| F-007 | Medium | Public booking service list was disconnected from admin service publishing | Partially remediated | Published SQL services populate booking select; static options remain fallback; static service-detail pages not yet DB-driven |
| F-008 | High | Public/private media handling not integrated with admin | Partially remediated | Public-only JPEG/PNG/WebP re-encoding and script restrictions; private media and assignment/recovery remain disabled |
| F-009 | Medium | Multilingual system is not first-party complete | Partially remediated | Admin translation catalog and revision history now exist; public first-party runtime, reviewed locale content, persistence, hreflang and RTL remain open |
| F-010 | High | Live runtime and staging acceptance unavailable | Blocked | Production and staging hosts inaccessible to browser inspection; owner/host-side verification required |
| F-011 | Medium | SEO, accessibility and performance baselines not measured | Partially remediated | Route SEO metadata editor and public metadata hydration added; no Lighthouse, WCAG manual review, Core Web Vitals, server-rendered crawler validation or complete crawl evidence recorded |
| F-012 | Medium | Curated homepage profile cards had mismatched alt text and one incorrect profile route | Fixed in source | Corrected alt text and Nicole card route; regression test added. Browser verification remains outstanding |

## Features implemented on the branch
- 43-table relational schema, seed data, PDO bootstrap and CLI migration runner; migration 002 retains requested membership plan keys.
- Super Admin provisioning, login/logout, session expiry/revocation, CSRF, rate limiting, server-side permissions and audit events.
- Admin modules for services, enquiries, destinations, cities, profiles/profile locations, administrator accounts/roles, public media, memberships, FAQs, page CMS, SEO metadata, translation catalog, contact-channel settings, audit history, sessions and system health.
- Public enquiry SQL persistence and membership application capture; notification email is separate.
- Member login, account setup and password changes are now SQL-backed with a one-time legacy JSON import and preserved password hashes (migration 005). Member admin and Super Admin accounts remain separate.
- Email-based admin password recovery with migration 004, hashed single-use tokens and session revocation.
- SQL-backed approved public contact-channel settings and a strict public allowlist endpoint.
- A unified responsive profile-directory filter UI with progressive disclosure and empty states.
- Corrected curated homepage profile-card image names and a mismatched Nicole profile link, with regression coverage.
- SQL-backed published country/service endpoints with safe fallback behavior.
- Preservation checks for the five payment preferences and approved published address.
- Removed `well-known-sanitized.zip` from both `main` and the remediation branch; extracted site files remain. Main deletion commit: `199ddbaf9188cf218a74dac7386d7c434350ec8b`.

## Security assessment
Implemented controls include password hashing, HTTPS-only admin login/setup, session ID regeneration, strict/HTTP-only/SameSite cookies, 30-minute idle timeout, database session revocation, login throttling, CSRF tokens, prepared SQL statements, escaped admin output, server-side permission checks, audit records, forced first-login password change and protection against removing the last active Super Admin.

Outstanding: verify migrations 004 and 005, legacy member-account import and actual administrator password-reset email delivery on staging; MFA, sensitive-operation approvals, full per-endpoint authorization/IDOR tests, private media delivery, upload malware scanning, audit tamper resistance beyond database permissions, full security-header compatibility, and real concurrent transaction tests on the hosting database. OWASP Top 10:2025 and ASVS 5.0.0 are reference frameworks; this report does not claim full conformance.

## Quality assurance
- GitHub Actions validates PHP 8.4 and 8.5, JavaScript syntax, member-storage/form-redirect/schema regressions, admin module assertions, booking directory assertions, enquiry storage assertions and project JSON/protected content.
- Run `48042454434` passed on PHP 8.4 and PHP 8.5 at code commit `1eb659c75da3371a57592955e9e675a315775d0a`, including 26 configured PHP regression tests, JavaScript syntax checks and project-data validation. This remains repository-level evidence only; live MySQL and browser acceptance are not covered.
- These tests are repository-level regression checks, not real MySQL integration tests or browser E2E tests.

## Performance, SEO and accessibility
No baseline or post-change LCP, INP, CLS, Lighthouse, real-user monitoring, full link crawl, WCAG 2.2 AA audit or screen-reader test has been recorded. Do not claim measured improvement or conformance. These remain required.

## Owner and hosting decisions required
- Verify destination availability and supply city/profile-location relationships. Confirm whether the 11 profile routes outside the 24-entry public directory are intentionally unlisted or should be published after consent and metadata review.
- Verify profile identities, adult status, publication consent, biographies, image rights and location disclosure.
- Confirm actual membership benefits, prices, commercial terms and activation/payment workflow.
- Confirm legal operator, jurisdiction, privacy contact, retention and third-party processing statements with professional review.
- Confirm mail provider, sender/recipient, SPF/DKIM and delivery.
- Verify HostSailor PHP extensions, database migration, file permissions, upload limits, backups and restoration.

## Release assessment
**NOT READY.** The branch is a substantial remediation step, not a completed acceptance result. Keep PR #1 draft and unmerged until the current CI run passes, remaining modules are implemented, staging browser/database/security/accessibility/performance checks are evidenced, owner data/legal decisions are resolved, and the owner explicitly authorizes merge and production deployment.

## Forensic follow-up — 2026-12-08

- The root .htaccess in the remediation branch contained doubled regex escaping in the dotfile FilesMatch rule and clean-URL rewrite conditions/rules. This could prevent the intended dotfile match and .html/index.html canonical redirects. Corrected in commit 4aff6880e04bea385e9b3de88ff48223a66d680c.
- Added a regression guard for the expected Apache patterns in scripts/validate_project.py (commit 1575c91ba54b01d5cb10a70e63a9e79afb3faeef). The guard and full workflow passed in run 48046940392; the setup-key guidance correction then passed in run 48047071058.
- Updated the initial Super Admin setup error message to explain VELORA_ADMIN_SETUP_KEY and VELORA_ADMIN_SETUP_KEY_FILE rather than directing the operator only to the project-local fallback (commit 861568a76470d10668ffd3bbb630fc39fcad3aec).
- Latest verified branch head at this report update: 861568a76470d10668ffd3bbb630fc39fcad3aec. GitHub Actions run 48047071058 passed PHP 8.4 and 8.5, including 26 regression tests per version, PHP lint, JavaScript syntax and project-data validation.
- PR #1 remains open, draft, unmerged and reported mergeable=false. The branch comparison against current main is diverged (537 commits ahead, 7 behind); its merge base is the original baseline 4d50615c85c56ac36c93b924640869688c2773a1, while current main is 3dc79e34cb3402ca0ba447b7cba2eb5ce1c3d7a5. Reconcile the branch history and resolve mergeability before merge.
- Current main still contains the textual membership labels “Pricing on request” and “price on request”; the remediation branch replaces them with “Private enquiry”. No numeric public rates were detected by the branch's static HTML/JSON and public data-endpoint checks. Do not assume the live site reflects either branch until deployment is verified.
- Both supplied website URLs remain inaccessible to the available browser inspection tool. This is an inspection limitation, not evidence that either site is offline. HostSailor database, mail, browser, accessibility, performance and backup/restore acceptance remain unverified.
- Older sections of the remediation tracker contain historical status wording. The current implementation state is reflected in this report and the current PR description; staging verification remains the release gate.
