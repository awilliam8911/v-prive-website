# Phase 01 — Source Remediation Report

**Project:** Velora Privé  
**Working branch:** `audit/remediation`  
**Baseline:** `main@4d50615c85c56ac36c93b924640869688c2773a1`  
**Review:** Draft PR #1  
**Status:** Source-level remediation complete for this phase; final runtime and production verification remain blocked.

## 1. Owner instructions preserved

The owner explicitly directed that:

- Every existing payment method must remain. The booking form and membership form continue to expose Cryptocurrency, Bank card, Bank transfer, Zelle, and PayPal. The existing footer payment marks and wording have not been removed.
- The currently published address must remain. The address text has not been changed or removed.

A regression validator now checks for all five payment-method values in both public forms and in the PHP handler, and checks the approved address in the homepage and privacy notice. These checks are intended to prevent accidental removal or change.

## 2. Source changes delivered

### Security

- Member account storage now fails closed when the JSON file cannot be read, contains invalid JSON, has an invalid root structure, or contains malformed account records. Previously, malformed storage could be treated as an empty installation.
- Login rate-limit storage is now accessed under an exclusive file lock. Old or malformed timestamp buckets are pruned, and corrupt/unreadable rate-limit data blocks the login attempt instead of silently resetting the limiter.
- Form return paths are centrally validated and protocol-relative destinations such as `//example.com` are rejected.
- Location status text is restricted to safe CSS class characters before being interpolated into the class attribute.

### Locations

- Added `Requires Confirmation` to the server-side allowlist, administrator select control, and frontend status styling.
- Existing location records were not reclassified. All 237 country records remain `Coming Soon` until the operator confirms actual coverage.

### Accessibility

- The responsive navigation now uses dialog semantics while open, keeps keyboard focus within the menu, supports Escape to close, and returns focus to the opener.

### Automated checks

- Added a GitHub Actions workflow for PHP lint, JavaScript syntax validation, PHP regression tests, JSON/schema checks, and content-preservation guards.
- Added PHP tests for valid/invalid member-account storage, stale login-rate-limit cleanup, and safe/unsafe form return paths.

## 3. Verification evidence

The completed GitHub Actions runs include successful checks for:

- PHP syntax across repository PHP files.
- JavaScript syntax across theme scripts.
- Member storage regression tests.
- Login rate-limit pruning regression tests.
- Form redirect validation regression tests.
- All JSON data files and the locations/profile metadata schemas.
- Presence of all five payment methods in both forms and the server-side handler.
- Presence of the approved published address on the homepage and privacy notice.

Latest workflow runs and current status are linked from the draft pull request. Do not treat source lint and unit tests as a substitute for live browser, server, or security testing.

## 4. Items not changed intentionally

- No payment method, payment mark, or current payment wording was removed.
- The current address was not altered.
- No country was marked Available without verified operator information.
- No profile location, availability, badge, testimonial, or rate was invented.
- No payment processor, checkout, or billing integration was introduced.
- No real member data or production secrets were changed.
- No production deployment was performed.

## 5. Remaining release blockers

| ID | Blocker | Why it remains open |
|---|---|---|
| REL-001 | Live website access | The live host could not be opened from the available audit environment. |
| REL-002 | Browser/device testing | No authenticated browser session or staging host was available for real end-to-end tests. |
| REL-003 | Hosting verification | Apache, PHP version, TLS, file permissions, and external storage path must be checked on the actual cPanel account. |
| REL-004 | Mail delivery | PHP `mail()`, mailbox delivery, SPF, and DKIM require a controlled test on the host. |
| REL-005 | Initial administrator provisioning | A unique setup key must be provisioned privately; the tracked file still contains a placeholder. |
| REL-006 | Private storage | The operator should set `private_dir` to a writable path outside the document root where supported and verify access denial. |
| REL-007 | Locations and profiles | The operator must supply actual cities, country coverage, and approved profile-location/availability metadata. |
| REL-008 | Security headers | CSP and HSTS require a tested host-specific rollout; a CSP should not be added blindly because the site contains inline scripts/styles and optional third-party integrations. |
| REL-009 | Legal and privacy review | The current address remains as instructed, but the operator should verify all privacy, legal-operator, retention, and third-party-processing statements. |
| REL-010 | Accessibility and performance | Keyboard/screen-reader checks, mobile layout, Lighthouse, and Core Web Vitals remain unmeasured. |

## 6. Final phase decision

**Source remediation: READY FOR REVIEW.**  
**Production release: NOT READY.**

The draft PR is open for review. Merge and deployment should wait until the release blockers are checked on a staging or production-like host and the operator approves the result.
