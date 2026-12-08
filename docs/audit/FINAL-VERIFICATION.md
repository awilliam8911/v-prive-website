# Final Verification — Velora Privé

**Status:** In progress — final acceptance has not been met.

## Verified repository evidence
- Remediation work is isolated on `audit/remediation`; PR #1 remains draft and unmerged.
- The legacy `well-known-sanitized.zip` archive was deleted from `main` in commit `199ddbaf9188cf218a74dac7386d7c434350ec8b` and is absent from the remediation branch. Extracted site files remain.
- Existing payment methods remain represented in SQL seed and public form validation: Cryptocurrency, Visa/Mastercard, Bank Transfer, Zelle and PayPal.
- The owner-approved published address remains protected by project regression validation.
- GitHub Actions run `48042454434` passed both PHP 8.4 and PHP 8.5 at code commit `1eb659c75da3371a57592955e9e675a315775d0a`, including 26 PHP regression tests, JavaScript syntax checks and protected project-data validation. This is repository-level evidence only.

## Not verified on staging
- HostSailor MySQL migration and migration 002 application.
- SQL create/update/archive and role-denial tests against real records.
- Migration 004 and the administrator password-reset email flow.
- Contact Channels admin CRUD, public allowlist endpoint and real navigation-link behavior.
- Public contact, booking and membership form SQL writes and transaction rollback.
- Actual PHP mail delivery and SPF/DKIM behavior.
- Country directory import and parity with the source JSON.
- Published service selector and profile directory behavior in a real browser.
- Public media upload, GD/WebP support, file permissions and script execution denial.
- Responsive desktop/tablet/mobile rendering, keyboard navigation and screen-reader behavior.
- Browser console/network errors, all public route status codes and broken internal links.
- Backup creation, restore to a separate database and rollback.

## Unresolved acceptance work
- Complete first-party translations for English, French, German, Spanish and Portuguese; language preference persistence; hreflang/canonical and RTL readiness.
- Public first-party translation runtime and complete translated route/content coverage; the admin translation catalog is available but public pages are not consistently wired to it.
- Full settings management beyond approved public contact channels, legal content versioning, and profile publication/consent verification.
- Public profile rendering from SQL or an explicitly reviewed static publishing workflow.
- Private media upload/delivery, media assignment, MFA, sensitive-change approvals and session monitoring. Administrator password-reset migration and email delivery still require staging verification.
- Full security endpoint tests, accessibility review, SEO crawl, and measured LCP/INP/CLS and Lighthouse baselines.
- Owner verification of legal operator/jurisdiction, retention, contact channels, profile consent, availability, membership benefits and prices.

- Verify the 35 static profile routes against the 24 public directory/search metadata records. The 11 additional routes are not currently listed; confirm whether they are intentionally unlisted or should be published, without fabricating profile data.

## Deployment decision
**NOT READY.** Do not merge or deploy production until current CI passes, staging acceptance evidence is recorded, owner/legal decisions are resolved, and the owner explicitly authorizes release. A green CI run alone is not sufficient.

## Forensic follow-up — 2026-12-08

- Latest branch head: 861568a76470d10668ffd3bbb630fc39fcad3aec.
- Latest CI run 48047071058 passed both PHP 8.4 and 8.5. Each job ran 26 regression test commands, PHP lint, JavaScript syntax validation and project-data validation.
- A root .htaccess regex escaping regression was corrected and a regression guard was added. This is source/CI evidence only; Apache behavior must still be tested on HostSailor staging.
- Initial setup-disabled guidance now documents the external setup-key environment variables.
- PR #1 is still draft, unmerged and not mergeable; current branch comparison is diverged (537 ahead, 7 behind). Do not merge until history is reconciled.
- Current main still contains textual “Pricing on request” labels; the remediation branch changes them to “Private enquiry”. Production/live content remains unverified.
- Release remains NOT READY until HostSailor staging acceptance, owner data/legal decisions, and explicit release approval are complete.
