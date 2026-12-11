# Phase 05 — ZIP-backed file audit and deployment integrity review

**Audit date:** 11 December 2026  
**Repository:** awilliam8911/v-prive-website  
**Source archive commit:** d92787cf44276388968f8afbb78b8caad8b68e7c  
**GitHub Actions artifact:** 16491930193 — velora-prive-deployment-d92787cf44276388968f8afbb78b8caad8b68e7c  
**Source ZIP SHA-256:** `f21fb9eb98f6b8a4271d376d3155855191a2146dd827f08c069428297475e75b`  
**Source ZIP size:** 24,089,237 bytes  
**Archive:** verified source ZIP generated from tracked Git files by the successful main-branch Project checks workflow.

## 1. Archive integrity and inventory

The GitHub Actions artifact wrapper and inner deployment ZIP were both downloaded and inspected. The inner ZIP passed `unzip -t` with no corrupt entries. It contains 975 archive entries: 846 tracked files, 128 repository directories and the archive root directory. The complete Git tree for the source commit returned 846 file blobs and 128 directory objects.

The package contains the application source and approved static assets, including the safe `.env.example` and protected-folder deny rules. It does **not** contain a populated `.env`, private key, member-data folder, populated database configuration, backup-encryption key or private gallery payload.

### Automated checks run against the extracted source tree

| Check | Result |
|---|---|
| PHP syntax | 315/315 files passed PHP lint |
| JavaScript syntax | 18/18 files passed Node syntax checking |
| Python validator syntax | Passed |
| Project data validator | Passed; 4 JSON data files, 237 location records, 24 profile metadata records, five payment methods and centrally managed private-by-default business identity validated |
| JSON parsing | 4/4 files parsed |
| XML parsing | 1/1 file parsed |
| Image decoding | 408/408 raster image files verified; no corrupt files, zero dimensions or oversized dimensions |
| SQL migration sequence | 35/35 numbered migrations present, 001–035 |
| Static PHP include references | 212 candidate references scanned; two are test-source string assertions, with no missing application include targets |
| Known-secret scan | No private-key PEM, AWS access key, GitHub token or live Stripe secret patterns found |
| Symlink scan | No symlinks in the extracted source tree |
| Private source files | No populated `.env` or `.key` file, member records or private gallery data in the source archive |
| Executable-code TODO scan | No TODO/FIXME/XXX/HACK markers in executable source; remaining incomplete items are explicitly documented |
| Standalone PHP regression scripts, local runtime | 82 passed; 2 could not run because this audit container's PHP CLI lacks the DOM/XML extension |
| GitHub Actions, exact source commit | Project checks passed on PHP 8.3–8.6; MySQL 8.0 fresh-install integration passed |

The two local-only test limitations are `tests/static-page-cms-test.php` and `tests/server-rendered-seo-test.php`; both stop because the audit container lacks PHP DOM/XML. They are not repository test failures: the complete Project checks workflow passed on PHP 8.3, 8.4, 8.5 and 8.6, where the required extension is installed. PR #33 also added DOM/XML, SimpleXML, cURL, GD/WebP, Sodium and ZipArchive checks to the staging preflight and aligned the cPanel documentation with those runtime requirements.

**Exact CI evidence for this archive:**
- Project checks: run 48723356721.
- Database installer integration: run 48723356688.

### Byte-identical duplicate groups

Ten byte-identical groups were found (22 files total). These are not automatic deletion candidates and were retained:

1. Root favicon and brand favicon.
2. `config/database.example.php` and `velora-private/database.example.php`.
3. `database/schema.sql` and migration 001 initial schema.
4. The three identical deny-all `.htaccess` files in the protected profile-media and legacy photo directories.
5. `model/mila/index.php` and `model/enma/index.php`.
6. Four image-copy groups across Lizzy (two), Emma and Ella.
7. One Emily image pair.

The three identical deny-all files are intentional: each protects a different physical directory. The other copies may be referenced by historical imports, source routes or rollback workflows and must not be deleted without a reference audit.

## 2. Catalogue and homepage preservation

- 35 model route folders and source pages.
- 26 language route folders.
- 10 service route folders.
- 88 public PHP entry routes: 35 model, 26 language, 10 service and 17 other public routes.
- 12 homepage VIP cards: Angel, Anna, Chloe, Ella, Emily, Emma, Jenny, Lizzy, Monica, Nicole, Nina and Tina.
- 12 separate curated homepage featured-model cards: Greta, Jean, Emma, Ahmed, Efe, Lucy, Liam, Priya, Leila, Jade, Ivan and Emily.
- 24 curated directory metadata entries in `assets/data/model-search.json`.
- The 12 VIP cards, 12 featured homepage cards, 24 directory metadata entries and 35 model source routes remain distinct sets.
- Five retained HTML files match the route-migration regression contract.
- No profile publication state, consent, adult-age evidence, image rights or availability was changed during this audit.

### Homepage media issue found and fixed

The ZIP-backed audit found that PR #30 had converted the twelve VIP images to placeholders and blocked direct legacy photo URLs, but a separate twelve-card **Our Exclusive Models** grid still contained direct `src` and responsive `srcset` references into the denied legacy photo folders. Those images would have returned 403 after deployment.

PR #34 fixed this before the final package was produced:
- Replaced the twelve featured-grid photo URLs and `srcset` values with neutral placeholders.
- Added stable profile slugs to the curated cards.
- Kept the grid hidden until the public SQL catalogue reports `managed=true`.
- Hydrated the twelve VIP and twelve standard featured cards from one `/profiles-data.php` request.
- VIP cards require the featured flag; standard featured cards additionally require `directory_visible`.
- Both collections accept only exact `/profile-media.php?slug=<slug>&id=<id>` URLs and fail closed if the catalogue or publication safeguards fail.

The homepage source now contains no direct `assets/uploads/2025/01/` or `assets/uploads/2026/` profile-photo paths. The original model and language source templates still contain historical source image references, but direct source-file routes are denied and their public clean routes are rendered through the gated profile/directory renderers.

## 3. Data integrity and owner-review findings

**Owner-review item — Enma/Mila:** `model/enma/index.php` is byte-identical to `model/mila/index.php`, its document title is “Mila”, and its canonical path is `/model/mila/`. The legacy importer enumerates all 35 folders by folder slug, so an import can create a separate legacy-review record with slug `enma` and display name Mila. It remains unpublished and consent-false by default. Do not delete the folder, rename the route, merge records or treat Enma as a separate public profile until the owner confirms whether it is a legacy alias or a distinct person.

The duplicate image groups were retained. PR #30's media migration duplicates shared published editorial assets when necessary and updates profile associations without changing publication or consent state. It does not authorize deleting the original source folders.

## 4. Security and private configuration findings

- PR #30 gates public profile-photo delivery on current profile publication, consent, adult-age attributes, safeguarding evidence, withdrawal status, public media visibility and clean evidence scans.
- Direct HTTP access is denied for the legacy `/assets/uploads/2025/01/` and `/assets/uploads/2026/` folders and the new `/uploads/profile-media/` folder.
- Profile-context uploads use protected storage; general site media uploads remain publicly accessible and are labelled accordingly in the admin UI.
- PR #31 adds exclusive-lock member login state, a ten-attempt rolling 15-minute limit by both IP and normalized account hash, a 0600 state file, bounded/pruned state and fail-closed behavior. It remains a single-host filesystem limiter; horizontally scaled deployments need a shared atomic store.
- PR #32 centralizes HTTPS detection. Direct server TLS is authoritative; `X-Forwarded-Proto: https` is accepted only when `REMOTE_ADDR` exactly matches an owner-configured IPv4/IPv6 address in `VELORA_TRUSTED_PROXY_IPS`. The default allowlist is empty.
- PR #33 adds host preflight checks for `pdo_mysql`, OpenSSL, fileinfo, zlib, DOM, SimpleXML, cURL, GD/WebP, Sodium and ZipArchive.
- The ZIP contains no populated `.env`, private key, member records or private gallery payload.

This remains a repository-source audit. It does not inspect untracked cPanel files, populated private configuration, live member data, actual database records, real filesystem permissions or proxy topology.

## 5. Sitemap and server-rendered SEO status

PR #27 corrected the sitemap publication bypass: static model/service seeds are excluded and those URLs are added from SQL only when the profile/service publication gates pass. If the database is unavailable, the sitemap can still serve ordinary static pages but does not leak model/service URLs from the static seed.

PR #28 added server-rendered SEO metadata for approved profile and service routes. PR #34 preserves fail-closed homepage cards. The older source scan that counted metadata across 88 source `index.php` files predates the dynamic renderers and is not a valid measure of the current public response HTML. The remaining SEO acceptance task is to run the crawler against staging and inspect the 17 other static public routes plus every dynamic route for canonical, description, robots and Open Graph output. Do not claim zero missing metadata until that current crawler report exists.

## 6. Remaining acceptance boundaries

- Obtain owner confirmation on the Enma/Mila alias before changing profile identity or route mappings.
- On HostSailor cPanel, confirm the required PHP extensions in the active PHP handler. The local audit container lacked DOM/XML; the new preflight now detects this instead of silently passing.
- Verify the actual TLS termination topology and exact reverse-proxy source IP before populating `VELORA_TRUSTED_PROXY_IPS`; leave it blank until HostSailor confirms the immediate peer address.
- Perform route-by-route browser checks on staging, including both homepage model collections, approved/withdrawn profile images, direct legacy-photo 403 responses, Apache/LiteSpeed rewrites and staging noindex.
- Verify the actual staging database migration state; never import the fresh-install bundle over populated data.
- Verify PHP mail() delivery, SMTP decision, cPanel cron jobs, private directory permissions, file upload, backup and restore behavior.
- Complete legacy shared gallery migration into explicit profile/member grants, and verify real ClamAV daemon integration if enabled.
- Complete independent penetration testing/OWASP ASVS verification and owner/legal approval of privacy retention and erasure.
- Keep production untouched until staging acceptance and explicit owner authorization.

## 7. Scope statement

This phase used the exact successful main-branch deployment ZIP, automated syntax/data/image/security scans across the extracted 846-file tree, the repository's PHP regression suite, the PHP 8.3–8.6 CI matrix and MySQL 8.0 installer integration. It is materially deeper than a Git tree-only inventory, but it is not a manual semantic review of every line of all 846 files and cannot certify the live cPanel deployment or populated database.
