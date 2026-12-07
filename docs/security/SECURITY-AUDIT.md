# Security Audit — Initial Source Review

**Baseline:** `main@4d50615c85c56ac36c93b924640869688c2773a1`  
**Status:** Partial source review only. No intrusive testing or production mutation was performed.

## Positive controls observed

- `send-message.php` requires POST for submissions and validates a session-bound CSRF token.
- Public forms have server-side field cleaning, allowlisted form types/topics/services/payment preferences, a honeypot, and a short IP throttle.
- Member authentication uses password hashing/verification, strict session mode, HTTP-only cookies, SameSite Strict, session ID rotation, inactivity timeout, and a login-attempt throttle.
- `private-gallery.php` requires an authenticated member, validates a conservative filename pattern, resolves real paths, checks path containment, and sends private/no-store and nosniff headers.
- `locations-admin.php` checks an authenticated admin role and CSRF token before accepting a bounded JSON payload.
- `includes/.htaccess` denies direct access to files under the includes directory on Apache.

## Initial findings requiring follow-up

| ID | Severity | Finding | Evidence | Remediation / verification |
|---|---|---|---|---|
| SEC-001 | High | Setup key is stored in a tracked PHP configuration file, albeit currently a placeholder that disables first-admin setup | `includes/member-config.php` | Still open: provision the real key privately at deployment and move secrets outside version control where hosting permits |
| SEC-002 | High | Member private storage defaults to `includes/.private`, relying on Apache access denial | `includes/member-lib.php`, `includes/.htaccess` | Prefer storage outside document root; verify deny rules and direct URL denial on target host |
| SEC-003 | Medium | Login rate-limit state and form throttle use local filesystem/temp storage; behavior across multiple servers and retention/locking should be reviewed | `includes/member-lib.php`, `send-message.php` | Test concurrency, cleanup, and shared-host behavior; document single-host assumption |
| SEC-004 | Medium | HTTPS detection controls Secure cookie attribute based on `$_SERVER['HTTPS']`; reverse-proxy behavior is host-dependent | `includes/member-lib.php`, `member-auth.php`, `send-message.php` | Verify TLS termination and proxy headers with hosting provider; do not trust arbitrary forwarded headers |
| SEC-005 | Medium | No CSP or HSTS is set in repository `.htaccess` | `.htaccess` | Inventory inline scripts and external assets, then stage a compatible policy and HTTPS-only HSTS |
| SEC-006 | Medium | Public form redirects report success for a populated honeypot, which is a deliberate anti-bot response but must be verified not to trigger real mail | `send-message.php` | Regression test that honeypot submissions never call mail() |
| SEC-007 | Low | Login limiter clears the IP bucket on successful login; consider whether shared-IP abuse behavior is acceptable | `includes/member-lib.php`, `member-auth.php` | Threat-model shared IPs and test intended rate-limiting behavior |
| SEC-008 | ~~Medium~~ Fixed in source | Location admin status enum omitted `Requires Confirmation` | `locations-admin.php`, `member-area.php`, `locations-admin.js`, `velora-features.css` | Added the status consistently to admin validation, UI, and frontend styling; existing country records were not reclassified |

## Important commercial/privacy consistency risk

Public content displays payment-provider marks and “Secure payments accepted”, while README/FAQ state that the site does not process payments. The privacy notice states that payment preference is collected but no payment is taken. Booking policy also describes deposits. This requires content and operational reconciliation, not an invented payment integration.

| SEC-010 | Medium | Form handler accepted protocol-relative return paths beginning with `//` | `includes/form-lib.php`, `send-message.php` | Fixed in source: shared return-path validation rejects protocol-relative destinations; regression tests added |\n| SEC-011 | Medium | Login-attempt JSON retained stale IP keys and clear/write operations were not consistently locked | `includes/member-lib.php` | Fixed in source: stale/malformed entries are pruned; reads and writes are locked; malformed/unreadable state fails closed; regression test added |\n\n| SEC-013 | Low | Responsive navigation did not contain keyboard focus or identify itself as a modal dialog while open | `assets/theme/site.js` | Fixed in source: dialog semantics, Tab focus containment, Escape close, and focus return added; JS syntax checks passed |\n\n## Remediation applied\n\n- **SEC-009 — High, fixed and tested:** member account storage previously treated unreadable or malformed JSON as an empty user list. That could make a damaged store appear to be a fresh installation if a setup key had been provisioned. `member_decode_users()` now fails closed on invalid JSON, invalid top-level data, and malformed account records. PHP regression tests cover valid, empty, and malformed stores.\n\n| SEC-012 | Low | Location status text was interpolated into a CSS class using whitespace-only normalization | `assets/theme/locations.js` | Fixed in source: class tokens are now restricted to lowercase alphanumeric/hyphen characters; JavaScript syntax check passed |\n\n## ASVS / OWASP coverage status

OWASP Top 10:2025 and ASVS 5.0.0 are the requested assessment frameworks. At this stage only a preliminary mapping is possible:

- Authentication and session management: source reviewed; host/runtime tests outstanding.
- Access control: source reviewed for member/admin endpoints; full route/role matrix outstanding.
- Injection and output encoding: partial review; all endpoints and dynamic HTML sinks need systematic inspection.
- CSRF: token checks observed on form, auth and location-admin writes; browser and integration tests outstanding.
- File handling: private gallery path checks observed; upload workflow and hosting access checks outstanding.
- Security configuration: root headers and includes access rules reviewed; production headers and server configuration unknown.
- Logging/privacy: logging and retention review incomplete.

No Critical finding is asserted from the current evidence. This document is not a penetration-test certificate or a declaration of compliance.
