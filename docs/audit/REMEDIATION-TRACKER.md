# Remediation Tracker

Baseline: `main@4d50615c85c56ac36c93b924640869688c2773a1`  
Working branch: `audit/remediation`

| ID | Priority | Finding | Status | Next action / evidence required |
|---|---|---|---|---|
| BASE-001 | P1 | Locations are country-only; no city/profile relationships | Open | Country-level status management now includes Requires Confirmation; city/profile relationships still need a verified schema and real data |
| BASE-002 | P1 | All 237 countries are Coming Soon | Owner input | Operator must identify actual serviceable destinations; do not set Available without verification |
| BASE-003 | P1 | All 24 profile metadata records are blank | Owner input | Business must supply approved location and availability data; do not invent profile details |
| BASE-004 | P1 | Language support appears to rely partly on a Google Translate proxy, not a first-party complete translation catalog | Open | Inspect all language UI paths; implement first-party catalogs only with reviewed translations |
| BASE-005 | — | Existing payment methods and presentation | Owner decision recorded | Preserve all five existing methods and current payment presentation exactly; no removal or rewrite authorised |
| BASE-006 | — | Published address | Owner decision recorded | Preserve the currently published address exactly; no replacement or removal authorised |
| BASE-007 | P1 | First-admin setup is disabled while setup key is a placeholder | Owner input | Provision a unique secret privately at deployment; never commit it |
| BASE-008 | P2 | Security headers lack repository-level CSP/HSTS | Open | Review inline scripts, external assets, HTTPS and host configuration before deploying compatible headers |
| BASE-009 | P3 | 23.47 MB sanitized ZIP committed alongside extracted site | Open | Confirm artifact retention need; avoid destructive deletion without approval |
| BASE-010 | P0 | Live site/runtime cannot currently be reached from audit environment | Blocked | Retry from browser/Codespaces or obtain staging access; capture HTTP, console, network and responsive evidence |
| QA-001 | P1 | No test suite or CI workflow was visible in the repository inventory | In progress | GitHub Actions checks and PHP regression tests are in place; completed runs passed, with the latest branch-head run queued at the time of this report |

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
