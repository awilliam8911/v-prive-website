# Remediation Tracker

Baseline: `main@4d50615c85c56ac36c93b924640869688c2773a1`  
Working branch: `audit/remediation`

| ID | Priority | Finding | Status | Next action / evidence required |
|---|---|---|---|---|
| BASE-001 | P1 | Locations are country-only; no city/profile relationships | Open | Design a stable country/city/profile schema and connect booking context after verifying existing forms and admin workflow |
| BASE-002 | P1 | All 237 countries are Coming Soon | Owner input | Operator must identify actual serviceable destinations; do not set Available without verification |
| BASE-003 | P1 | All 24 profile metadata records are blank | Owner input | Business must supply approved location and availability data; do not invent profile details |
| BASE-004 | P1 | Language support appears to rely partly on a Google Translate proxy, not a first-party complete translation catalog | Open | Inspect all language UI paths; implement first-party catalogs only with reviewed translations |
| BASE-005 | P0/P1 | Payment messaging is inconsistent: no checkout documented, but payment logos/caption and deposit wording are published | Open / owner input | Reconcile all public claims with the real payment workflow; owner must confirm accepted methods and deposit terms |
| BASE-006 | P0 | Privacy notice and footers publish an apparent placeholder address | Owner input | Obtain legal operator name, address, jurisdiction, and privacy contact details; do not fabricate replacements |
| BASE-007 | P1 | First-admin setup is disabled while setup key is a placeholder | Owner input | Provision a unique secret privately at deployment; never commit it |
| BASE-008 | P2 | Security headers lack repository-level CSP/HSTS | Open | Review inline scripts, external assets, HTTPS and host configuration before deploying compatible headers |
| BASE-009 | P3 | 23.47 MB sanitized ZIP committed alongside extracted site | Open | Confirm artifact retention need; avoid destructive deletion without approval |
| BASE-010 | P0 | Live site/runtime cannot currently be reached from audit environment | Blocked | Retry from browser/Codespaces or obtain staging access; capture HTTP, console, network and responsive evidence |
| QA-001 | P1 | No test suite or CI workflow was visible in the repository inventory | Open | Add lightweight PHP lint, JSON validation and JavaScript syntax checks after baseline runtime is available |

## Rules

- An item is not complete merely because code was changed.
- Attach reproduction and test evidence before closing behavioural findings.
- Owner-input items remain blockers until confirmed by the business.
- Production deployment and live data changes are outside the current authorisation.
