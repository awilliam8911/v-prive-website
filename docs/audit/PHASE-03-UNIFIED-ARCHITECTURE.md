# Phase 03 — Unified application architecture audit

**Audit date:** 10 December 2026  
**Source baseline:** main at `d8efea6a91b5e330ee8574225e04a37e2e507bde`, immediately after PR #23.  
**Purpose:** replace the stale pre-unification architecture snapshot in Phase 02 with a current repository inventory and an honest separation between code-level verification and hosting acceptance.

## Repository inventory

The recursive Git tree contained 825 tracked files at the source baseline:

| Area | Count |
|---|---:|
| PHP files | 302 |
| PHP regression tests | 78 |
| SQL files | 38 |
| Numbered SQL migrations | 35 |
| JavaScript files | 18 |
| CSS files | 7 |
| HTML files retained intentionally | 5 |
| WebP images | 358 |
| JPEG images | 44 |
| PNG images | 4 |

The public PHP route migration has 88 page entry files: 35 model routes, 26 language routes, 10 service routes and 17 other public routes. The remaining five HTML files are documented in `docs/ROUTE-MIGRATION.md` and are not active public page routes.

Counts describe the committed Git tree at the source baseline, not generated, ignored or server-only files.

## Architecture outcomes in the repository

1. **One project folder:** application routes, shared PHP code, assets, database scripts, documentation and the private configuration folder are held in the same Velora project. The private environment file is `velora-private/.env`; real credentials are not committed.
2. **Private configuration:** a non-executing dotenv parser validates syntax, permissions and duplicate keys. Legacy project-local PHP config remains available during a non-destructive migration.
3. **Database foundation:** shared PDO configuration supports environment variables and protected legacy configuration. `database/database.sql` is the consolidated fresh-install bundle; numbered migrations remain available for upgrades.
4. **PHP public routing:** 88 public page entry files use PHP extensions with clean URLs, legacy redirects and importer identity compatibility. The five retained HTML files are deliberate.
5. **Model catalogue:** all 35 model route folders remain. Profile publication still depends on SQL publication, age, consent, public-media and safeguarding gates. VIP and directory selection remain curated display sets, not automatic publication grants.
6. **Super Admin business identity:** logo/favicon assets, distinct registered-office/business/correspondence/branch addresses, draft preview, MFA-protected publishing, revisions and rollback are implemented in the identity workspace.
7. **Operational controls:** role permissions, audit history, session controls, MFA, dual approvals, scheduled workers, encrypted backups and optional integrations have dedicated PHP modules and regression coverage.
8. **Member boundary:** the member portal remains a separate identity boundary from Super Admin. Existing `includes/.private/` account data is preserved; new installs use protected project-local member storage. File backups include the protected member payload inside the encrypted archive.

## Code-level verification

- CI syntax-checks PHP files and JavaScript assets.
- The project regression suite runs on PHP 8.3, 8.4, 8.5 and 8.6.
- The data validator checks repository JSON/content constraints.
- The database integration workflow imports the consolidated installer into a fresh MySQL 8.0 database and checks schema/migration integrity.
- PR #22 (private environment/member-data backup hardening) and PR #23 (environment-template consistency) were merged after their checks passed.

A green workflow is evidence for the tested repository and CI environment only. It does not prove that the actual cPanel host has the same PHP extensions, permissions, mail setup, Apache modules or cron behavior.

## Remaining acceptance and owner-input boundaries

These are not safely certifiable from repository CI alone:

- **cPanel staging acceptance:** verify the actual PHP version/extensions, PDO grants, uploads, file ownership/permissions, Apache/LiteSpeed rewrites, HTTPS, sessions, email delivery, scheduled jobs and browser behavior on the target host.
- **Email transport:** enquiry notification currently uses PHP `mail()`. Authenticated SMTP requires an owner-selected mail host, credentials and staging delivery test.
- **Remote recovery:** S3-compatible replication remains disabled until provider endpoint, bucket, region and least-privilege credentials are supplied. Perform a real decrypt/restore rehearsal before relying on it.
- **Malware scanning:** ClamAV remains optional and must only be enabled if the host provides a reachable local daemon/socket.
- **External messaging and inbound integrations:** WhatsApp/SMS or other provider-specific delivery requires an owner-selected provider, account, credentials, webhook verification configuration and delivery tests.
- **Search Console:** OAuth/API integration requires a verified Search Console property and owner-authorized credentials. The internal crawler is not a substitute for Search Console.
- **Localization:** translation workflow and localized content are implemented, but translation completeness and reciprocal hreflang coverage must be reviewed route-by-route before claiming full localization.
- **Legacy gallery migration:** audit and migrate old shared gallery files to explicit member/profile grants before depending on member-specific permissions for every historical file.
- **Legal and privacy governance:** the owner must approve the real legal operator details, address-publication choices, privacy notices, lawful bases, retention periods, erasure policy, consent language and third-party disclosures.
- **Independent assurance:** conduct browser/device, accessibility, performance and independent penetration/security testing against the deployed staging site.

## Deployment safety

- Never overwrite a populated production database with `database/database.sql`; it is for a fresh empty database only.
- Back up the current cPanel files and database before deployment.
- Preserve the live `velora-private/.env`, encryption keys, private media and member data. A source ZIP contains only placeholders; it must not replace populated server secrets.
- Deploy from cPanel File Manager without requiring Terminal/SSH. Use the step-by-step procedure in `docs/DEPLOYMENT.md`.
- Do not remove legacy data, old route snapshots or compatibility configuration until staging verification and an explicit migration plan are complete.

## Conclusion

The repository now has a unified PHP-first route architecture, project-local private configuration, consolidated database installation path and central Super Admin business identity workflows. “Code-complete” must remain scoped to the committed features and automated checks above. The remaining host, provider, legal and independent-assurance items require real-world inputs and acceptance evidence; they are not silently marked complete.
