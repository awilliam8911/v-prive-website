# Phase 04 — Repository forensic inventory and current acceptance findings

**Audit date:** 11 December 2026  
**Repository:** awilliam8911/v-prive-website  
**Audited ref:** main at `d92787cf44276388968f8afbb78b8caad8b68e7c`  
**Method:** GitHub recursive Git tree inventory, PR metadata review, workflow-run review, and targeted source inspection of routing, bootstrap/configuration, database installation, deployment and release documentation.

## 1. Exact tracked-tree inventory

The recursive Git tree for the audited commit was complete (GitHub returned truncated=false):

- 974 tree entries in total.
- 846 tracked file blobs.
- 128 directory entries.

| File type | Count |
|---|---:|
| PHP | 315 |
| WebP | 358 |
| JPEG/JPG | 44 |
| SQL | 38 |
| Markdown | 29 |
| JavaScript | 18 |
| CSS | 7 |
| HTML | 5 |
| PNG | 4 |
| JSON | 4 |
| YAML workflow files | 2 |
| .gitignore | 2 |
| .htaccess | 8 |
| WOFF2 | 3 |
| ICO | 2 |
| WEBM | 1 |
| TXT | 1 |
| Python | 1 |
| XML | 1 |
| .example | 1 |
| SVG | 1 |
| .gitkeep | 1 |
| **Total** | **846** |

The counts are from the committed Git tree. They do not include ignored server-only files, generated files, cPanel runtime files or populated private secrets.

### Top-level file distribution

| Top-level path | Files |
|---|---:|
| assets | 443 |
| admin | 63 |
| root-level files | 41 |
| database | 38 |
| model | 35 |
| includes | 27 |
| language | 26 |
| tests | 84 |
| docs | 30 |
| scripts | 15 |
| service | 10 |
| velora-private | 9 |
| uploads | 6 |
| .github | 2 |
| Other top-level route/content folders | 17 |

The tree includes 35 model profile folders/routes. The route architecture document records 88 public PHP entry routes: 35 model, 26 language, 10 service and 17 other public routes. Five HTML files are retained intentionally.

## 2. Pull-request disposition

The repository returned 34 pull requests. Current state:

- 30 merged.
- 4 closed without merge: #1, #8, #11 and #12.
- 0 open pull requests.

The four unmerged PRs are historical/superseded work. PR #1's remediation snapshot was reconciled through #2; #8 was superseded by #9; #11's staging preflight work was superseded by the later staging/readiness work in #13; #12's VIP catalogue changes were superseded by #13. They should not be merged or revived as-is.

The PR register records 1,083 changed-file entries across PRs #1–#34 (986 for #1–#24, 87 for #25–#32, 7 for #33 and 3 for #34). This is a count of per-PR changed-file records, not unique repository paths; files may occur in multiple PRs.

The latest merged PR is #34, which gates the separate homepage featured-model grid through the approved profile catalogue. The audited main commit is `d92787cf44276388968f8afbb78b8caad8b68e7c`.

## 3. CI evidence

The PR #34 head (`d573dcf635fbaad53521597d91831f20575bed42`) passed both GitHub Actions workflows. The merged main commit `d92787cf44276388968f8afbb78b8caad8b68e7c` also passed both push-triggered workflows:

- Project checks: run 48723356721 (PHP 8.3–8.6 matrix, PHP lint, JavaScript syntax, regression suite and project-data validation).
- Database installer integration: run 48723356688 (fresh MySQL 8.0 import).

The project workflow currently tests PHP 8.3, 8.4, 8.5 and 8.6, JavaScript syntax, PHP regression tests and project-data validation. The database workflow imports database/database.sql into an empty MySQL 8.0 database and validates the 35 migration records, checksum shape, foreign keys and selected schema invariants.

This evidence does not certify the HostSailor cPanel environment, browser/device behavior, live mail delivery, cron jobs, actual private-directory permissions, backup restoration or independent penetration testing.

## 4. Targeted source findings

### Fixed in the accompanying routing/release hardening change

1. The /sitemap.php endpoint is intentionally canonical: robots.txt advertises it and the SEO crawler expects it. The earlier permanent redirect from /sitemap.xml is therefore preserved; the redundant unreachable internal rewrite was removed. The environment-aware /robots.txt rewrite is also preserved and regression-tested.
2. The generic CMS page fallback appeared before denial rules for several protected source/tooling directories. Nonexistent child paths could be consumed by the generic route before those denials. The protected-directory rules now precede the fallback.
3. A regression test was added to assert the sitemap behavior and protected-path rule ordering, and the test is included in Project checks.
4. docs/RELEASE-CHECKLIST.md contained obsolete database steps referencing schema.sql, seed.sql and migrations 002–020, conflicting with the current consolidated database/database.sql fresh-install bundle and migrations 001–035. It has been replaced with a current staged acceptance checklist.
5. docs/TESTING.md described an obsolete PHP matrix and incomplete test coverage. It now reflects the current CI matrix and distinguishes CI from host acceptance.
6. PR #27 gates sitemap model/service entries on current publication state; PR #28 renders approved profile/service SEO metadata server-side; PR #29 removes legacy directory cards that cannot be proven eligible.
7. PR #30 gates profile photographs through `/profile-media.php`, blocks direct access to legacy photo directories, adds protected profile-context uploads and a batched migration that preserves shared editorial media.
8. PR #31 adds independent per-IP and per-account member login throttles, bounded/permission-restricted state storage and regression coverage for distributed password spraying.
9. PR #32 centralizes HTTPS detection; forwarded HTTPS is accepted only from exact owner-configured proxy IPs, with an empty default allowlist and tests for IPv4/IPv6 and untrusted headers.
10. PR #33 adds DOM/XML, SimpleXML, cURL, GD/WebP, Sodium and ZipArchive to the cPanel staging preflight and updates the deployment extension/migration requirements.
11. PR #34 replaces the separate twelve-card homepage featured-model grid's direct legacy photo paths with placeholders and hydrates it only from the approved SQL catalogue; the twelve VIP cards remain a separate collection.

### Architecture and feature acceptance still requiring evidence or work

- The CMS is not yet an unrestricted visual page builder. Rich block-specific layouts, comprehensive route previews, separate desktop/mobile navigation configuration, complete translated header/footer editing and broader editorial comparisons remain known gaps.
- Translation catalogue and workflow code do not prove human-reviewed translation coverage or reciprocal hreflang on every dynamic route.
- Authenticated SMTP is not implemented; current enquiry transport uses PHP mail().
- S3-compatible replication is optional and disabled pending real provider settings and a restore rehearsal.
- ClamAV is optional and depends on a reachable local daemon/socket.
- Provider-specific WhatsApp/SMS delivery, inbound webhooks and Google Search Console require owner-selected accounts and credentials.
- Legacy shared gallery migration to explicit profile/member grants remains an acceptance item.
- Member login throttling and trusted-proxy HTTPS detection are now hardened in source; actual cPanel concurrency, proxy IP and cookie-flag verification remain host acceptance tasks.
- Automatic legal erasure, independent penetration testing and full ASVS assessment remain open.
- cPanel staging acceptance is still required for Apache/LiteSpeed rewrite behavior, PHP extensions, filesystem permissions, sessions, database grants, email, cron and browser/device behavior.

## 5. Preservation and deployment constraints

- Never import database/database.sql into a populated database. It is a fresh-install bundle only.
- For an existing database, back up, inspect schema_migrations and apply only verified pending migrations.
- Migration 006 is non-idempotent and must not be blindly rerun after partial failure.
- Preserve the live velora-private/.env, MFA and backup-encryption keys, private media, member records and uploads.
- Keep production untouched until staging acceptance and separate owner authorization.
- Preserve the 35 model routes, the curated 24 directory metadata entries, the twelve featured homepage cards and the twelve owner-selected VIP profiles as separate sets.
- Keep all five payment methods and do not publish numeric prices.

## 6. Scope limitation and next audit pass

This report is the recursive **path inventory** and PR/workflow reconciliation. The ZIP-backed audit in Phase 05 extends it with the exact main-branch deployment archive, syntax checks across all 315 PHP files and 18 JavaScript files, image decoding across all 408 raster assets, data validation, include-path checks and the complete CI regression suite. This still does not constitute a manual semantic review of every line, a visual review of every asset, a test against populated staging records, or a comparison with the actual cPanel filesystem and database. Do not label the repository fully code-complete or the site production-ready until those remaining boundaries are closed.
