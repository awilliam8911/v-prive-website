# Security Audit — Remediation Branch

**Baseline:** `main@4d50615c85c56ac36c93b924640869688c2773a1`  
**Working branch:** `audit/remediation`  
**Status:** Partial source review and regression testing; no penetration-test or staging-runtime claim.

## Scope and method
Reviewed PHP authentication, session handling, form processing, database access, admin RBAC, upload handling, protected configuration, `.htaccess` rules and public data endpoints. OWASP Top 10:2025 and ASVS 5.0.0 are reference frameworks. This is not a certification or complete ASVS assessment.

## Implemented controls
- SQL Super Admin setup is HTTPS-only, requires a one-time high-entropy setup key, an empty admin table, CSRF validation, a 14+ character password and a serialized first-account lock. Setup becomes unavailable after the first account.
- SQL admin authentication uses PHP password hashing/verification, session ID regeneration, strict/HTTP-only/SameSite cookies, a 30-minute idle timeout, database-backed session revocation and login throttling.
- Server-side permission checks guard admin modules. Writes use CSRF validation and prepared statements; admin output is escaped.
- First-login password change is enforced by `velora_admin_require()`. Password change verifies the current password, updates the hash and revokes all sessions.
- Administrator password recovery is available from the login page. It stores only SHA-256 token hashes, expires links after 30 minutes, invalidates older links, uses generic account-existence responses, throttles requests, sends via the configured sender on an allowlisted HTTPS host, and revokes active sessions when a reset completes. Actual delivery still requires staging verification.
- Admin user management blocks self-modification, restricts Super Admin assignment to a current Super Admin, serializes last-Super-Admin changes with a role-row lock, and suspends/disables rather than hard-deletes accounts.
- Privileged operations write audit events. Audit History is read-only through the UI.
- Public forms validate POST, CSRF, a honeypot, allowed form types/payment preferences and a short hashed-IP throttle. Requests are stored transactionally in SQL before successful receipt is reported. Email notification is separate.
- SQL queries use PDO prepared statements. The location import is transactional and only allowed when the SQL countries table is empty.
- Public media accepts JPEG/PNG/WebP only, verifies PHP upload provenance and MIME/signature, limits size/dimensions/pixel count, re-encodes image bytes and uses random filenames. Media is public only; private upload is disabled.
- The public FAQ hydrator renders text using `textContent`, not `innerHTML`.
- `velora-private/` is project-local, protected by both project-root and directory `.htaccess` rules, and populated PHP config files use restrictive permissions. The one-time admin setup file must be deleted after provisioning.

## Findings and status
| ID | Severity | Finding | Status | Remaining evidence |
|---|---|---|---|---|
| SEC-001 | High | Legacy member setup uses a setup secret | Partially remediated | `VELORA_SETUP_KEY` remains separate from `VELORA_ADMIN_SETUP_KEY`; verify the legacy flow on staging |
| SEC-002 | High | Private member files rely on configured storage and web-server denial | Partially remediated | Legacy member store remains filesystem-backed; verify actual document-root boundary, permissions and direct URL denial |
| SEC-003 | Medium | Rate-limit state uses local filesystem storage | Open | Test concurrent submissions, cleanup and multi-process behavior on HostSailor |
| SEC-004 | Medium | Secure-cookie behavior depends on PHP HTTPS detection | Open | Verify TLS termination and cookie flags on the actual host; do not trust arbitrary forwarded headers |
| SEC-005 | Medium | CSP/HSTS are not enabled in repository configuration | Open | Inventory inline scripts/external assets, stage compatible CSP, then confirm HSTS policy with host |
| SEC-006 | Medium | Honeypot response path must not create side effects | Fixed in source and regression test | Honeypot exits before SQL persistence and email delivery; CI asserts this ordering |
| SEC-007 | Medium | Password reset and MFA were not implemented | Partially remediated | Admin reset flow now uses hashed, single-use 30-minute tokens, email delivery, generic responses, throttling, CSRF, session revocation and audit events. Apply migration 004 and verify mail on staging. Optional TOTP/recovery workflow remains open |
| SEC-008 | Medium | Sensitive-operation approval workflow is absent | Partially remediated | Admin session review/revocation is implemented and regression-tested; sensitive changes still lack approval workflow |
| SEC-009 | High | Member JSON storage previously failed open on malformed input | Fixed in source | Fail-closed decoding and regression tests exist; staging file-permission tests remain |
| SEC-010 | Medium | Protocol-relative form return URLs | Fixed in source | Same-site redirect validation and regression tests exist |
| SEC-011 | Medium | Stale/unlocked member login limiter state | Fixed in source | Locked reads/writes, stale-entry pruning and regression test exist |
| SEC-012 | Low | Location status used unsafe CSS class interpolation | Fixed in source | Class tokens restricted to safe characters |
| SEC-013 | Low | Mobile navigation lacked focus containment and dialog semantics | Fixed in source | Keyboard focus trap, Escape close and focus return implemented; browser test remains |
| SEC-014 | High | Public forms previously lacked SQL persistence | Partially remediated | Transactional SQL storage added; real database insert/rollback and mail tests remain |
| SEC-015 | Medium | Public media upload path did not have a complete admin-safe flow | Partially remediated | Public-only image re-encoding added; private media, antivirus scanning and recovery remain disabled |

## Important privacy/commercial consistency risks
- Payment method names remain preferences only; no website checkout/payment processing is implemented. The existing public badges and payment wording require owner review to ensure they do not imply a processor integration that is not present.
- The current language selector uses a Google Translate proxy, which must be disclosed accurately. A complete first-party translation catalog is not implemented.
- Profile consent, adult-status evidence, legal operator identity, jurisdiction, retention, actual communication providers and third-party disclosures require owner evidence and professional review.
- Existing static profile and testimonial content has not been independently verified. Do not treat it as confirmed or fabricate replacements.

## ASVS / OWASP coverage status
- Authentication/session management: source controls implemented; reset/MFA and live-host verification outstanding.
- Access control: module permission checks exist; complete route/IDOR matrix and database integration tests outstanding.
- Injection/output encoding: prepared statements and escaped admin output observed; full sink-by-sink review outstanding.
- CSRF: tokens are checked on privileged writes; browser integration tests outstanding.
- File handling: public media re-encoding exists; private media and malware scanning are not implemented.
- Security configuration: `.htaccess` and private path protections exist; CSP/HSTS and proxy/TLS behavior need staging validation.
- Logging/privacy: audit records exist; retention, tamper resistance and data minimisation require further review.

No Critical finding is asserted from current source evidence. High and Medium findings remain open or partially remediated. No destructive, denial-of-service or unauthorised testing was performed.

## Forensic follow-up — 2026-12-08

- SEC-016 — Medium — Apache regex escaping regression: The remediation branch root .htaccess had doubled backslashes in the dotfile FilesMatch expression and clean-URL rewrite rules. This prevented those expressions from matching the intended ordinary dotfiles and HTML paths. Corrected in 4aff6880e04bea385e9b3de88ff48223a66d680c; added exact-rule regression assertions in scripts/validate_project.py in 1575c91ba54b01d5cb10a70e63a9e79afb3faeef. Both PHP-version jobs passed in run 48046940392. Host-side Apache behavior and direct URL denial still require staging verification.
- The initial setup-disabled error text was corrected to reference VELORA_ADMIN_SETUP_KEY and VELORA_ADMIN_SETUP_KEY_FILE in 861568a76470d10668ffd3bbb630fc39fcad3aec. Run 48047071058 passed on PHP 8.4 and 8.5.
- No evidence was found that this regex defect exposed a particular secret file; the risk is classified Medium pending inspection of the actual deployed document root. Do not infer a live compromise from the source defect alone.
