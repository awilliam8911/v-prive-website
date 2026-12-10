# Remediation Tracker

 > **Current status (10 December 2026):** The historical tracker below records earlier audit phases and must not be read as the current source inventory. PR #14 (`feature/code-completion-program`) adds migrations 021–029 and the follow-on security, booking, media, backup, SEO and localization code. Latest-head CI is being verified; staging acceptance and owner/legal approvals remain open. The authoritative implementation-gap register is `docs/audit/SUPER-ADMIN-BLUEPRINT-STATUS.md`.

| Current gate | Status | Evidence / next action |
|---|---|---|
| 29 SQL migrations and expanded Super Admin modules | Implemented in source on PR #14 | Apply/reconcile missing migrations 002–029 in order on a backed-up staging database; never blindly rerun migration 006 |
| Twelve named VIP profiles | Implemented in source | Exact names/routes/booking links/canonical URLs/SEO titles and name-matched image assets pass repository tests; public visibility requires owner-verified age, consent and safeguarding evidence |
| Homepage builder | Enhanced in source | UTC scheduling, revisions/comparison, accessible ordering and authenticated preview pass CI; staging browser verification remains |
| Super Admin operational queues | Implemented in source | Permission-filtered attention counts for privacy, security, safeguarding, booking, publishing and backups pass CI |
| Profile publication safeguards | Implemented in source | Legacy Review profiles fail closed; published profiles require numeric age, consent, clean/current identity/age/written-consent/image-release evidence and active public photo |
| PHP/JavaScript/project-data checks | Latest-head verification in progress | Require green CI on PHP 8.3, 8.4, 8.5 and 8.6 before merge |
| Remaining product gaps | Open / provider-dependent | See current blueprint status for richer CMS layouts, provider-specific messaging/inbound hooks, privacy erasure/retention policy, Search Console, advanced analytics and provider/host acceptance |
| HostSailor acceptance | Blocked pending operator tests | phpMyAdmin migrations, private storage permissions, mail/DNS, cPanel Cron Jobs, browser/accessibility/performance, restore rehearsal |
| Owner/legal verification | Requires owner input | Profile identity/adult status/consent/image rights/public scope, availability/coverage, legal operator and privacy/retention details |
