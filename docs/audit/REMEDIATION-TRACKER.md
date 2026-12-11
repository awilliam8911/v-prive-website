# Historical Remediation Tracker — PR #14 Baseline

> **Historical snapshot only.** This tracker reflects the PR #14 state and its 29-migration baseline. Current PR status, source inventory and acceptance gaps are maintained in [Phase 04](PHASE-04-FORENSIC-INVENTORY.md), [Phase 05](PHASE-05-ZIP-BACKED-FILE-AUDIT.md), the [security audit](../security/SECURITY-AUDIT.md) and the [release checklist](../RELEASE-CHECKLIST.md). Current main is `d92787cf44276388968f8afbb78b8caad8b68e7c`; 34 PRs, 30 merged, 4 superseded closed and zero open.

 > **Current status (10 December 2026):** PR #14 is merged to `main` at `f958f1331d433c84155d5bbb0ac9a1857f66dac1`; there are zero open pull requests. Main CI run 48461454972 passed on PHP 8.3, 8.4, 8.5 and 8.6. HostSailor staging acceptance and owner/legal approvals remain open. The authoritative implementation-gap register is `docs/audit/SUPER-ADMIN-BLUEPRINT-STATUS.md`.

| Current gate | Status | Evidence / next action |
|---|---|---|
| 29 SQL migrations and expanded Super Admin modules | Implemented in source on PR #14 | Apply/reconcile missing migrations 002–029 in order on a backed-up staging database; never blindly rerun migration 006 |
| Twelve named VIP profiles | Implemented in source | Exact names/routes/booking links/canonical URLs/SEO titles and name-matched image assets pass repository tests; public visibility requires owner-verified age, consent and safeguarding evidence |
| Homepage builder | Enhanced in source | UTC scheduling, revisions/comparison, accessible ordering and authenticated preview pass CI; staging browser verification remains |
| Super Admin operational queues | Implemented in source | Permission-filtered attention counts for privacy, security, safeguarding, booking, publishing and backups pass CI |
| Profile publication safeguards | Implemented in source | Legacy Review profiles fail closed; published profiles require numeric age, consent, clean/current identity/age/written-consent/image-release evidence and active public photo |
| PHP/JavaScript/project-data checks | Passed on merged main | CI run 48461454972 passed on PHP 8.3, 8.4, 8.5 and 8.6 |
| Remaining product gaps | Open / provider-dependent | See current blueprint status for richer CMS layouts, provider-specific messaging/inbound hooks, privacy erasure/retention policy, Search Console, advanced analytics and provider/host acceptance |
| HostSailor acceptance | Blocked pending operator tests | phpMyAdmin migrations, private storage permissions, mail/DNS, cPanel Cron Jobs, browser/accessibility/performance, restore rehearsal |
| Owner/legal verification | Requires owner input | Profile identity/adult status/consent/image rights/public scope, availability/coverage, legal operator and privacy/retention details |
