# Phase 05 — ZIP-backed file audit and sitemap publication remediation

**Audit date:** 10 December 2026  
**Repository:** awilliam8911/v-prive-website  
**Source archive commit:** 3d4f7092f973e7cf6b1b83ede562a0fadfad8281  
**GitHub Actions artifact:** 16402709833 — velora-prive-deployment-3d4f7092f973e7cf6b1b83ede562a0fadfad8281  
**Archive:** verified source ZIP, generated from tracked Git files by the successful main-branch Project checks workflow.

## 1. Archive integrity and inventory

The downloaded GitHub Actions artifact was a valid wrapper ZIP containing the exact source ZIP. Both ZIP layers passed integrity checks. The inner source archive contains 830 tracked files and 127 repository directories (the extracted prefix adds one filesystem root directory). The recursive Git tree for the same commit also returned 830 file blobs and 127 directory objects.

### Automated checks run against the extracted source tree

| Check | Result |
|---|---|
| PHP syntax | 305/305 files passed PHP lint |
| JavaScript syntax | 18/18 files passed Node syntax checking |
| Python validator syntax | Passed |
| Project data validator | Passed |
| JSON parsing | 4/4 files parsed |
| XML parsing | 1/1 file parsed |
| Image decoding | 408/408 image files verified; no corrupt files or invalid dimensions |
| SQL migration sequence at audited archive baseline | 35/35 numbered migrations present, 001–035; follow-up PR #28 adds migration 036 |
| Static PHP include references | 194 references checked; no missing application includes |
| Known-secret scan | No private-key PEM, AWS access key, GitHub token or live Stripe secret patterns found |
| Tracked private files | No populated .env or .key file present in the source archive |
| Standalone PHP regression scripts, local runtime | 79 passed; 1 could not run because this local PHP CLI lacks DOM/XML |
| GitHub Actions, exact source commit | Project checks passed on PHP 8.3–8.6; MySQL 8.0 fresh-install integration passed |

The local DOM/XML limitation is environmental, not a test failure in the repository. The corresponding test passed in the GitHub Actions matrix, which supplies the required extension.

## 2. Catalogue and preservation verification

- 35 model route folders and source pages.
- 26 language route folders.
- 10 service route folders.
- 88 public PHP entry routes.
- 12 homepage VIP cards verified directly from the homepage markup: Angel, Anna, Chloe, Ella, Emily, Emma, Jenny, Lizzy, Monica, Nicole, Nina and Tina.
- 24 curated directory metadata entries preserved in the protected source catalogue; the historical blank metadata snapshot is retained at velora-private/model-search.example.json.
- The 12 VIP cards, 24 directory entries and 35 model source routes remain distinct sets.
- Five retained HTML files match the route migration regression contract.
- No profile publication state, consent, age evidence, image rights or availability was changed during this audit.

## 3. Data integrity, duplicate and alias findings

Nine groups of byte-identical files were found. These are not automatically deletion candidates because several are compatibility copies or duplicated source media. They were preserved:

1. Root favicon and brand favicon.
2. config/database.example.php and velora-private/database.example.php.
3. database/schema.sql and migration 001 initial schema.
4. model/mila/index.php and model/enma/index.php.
5. Four image-copy groups across Lizzy (two), Emma and Ella.
6. One Emily image pair.

**Owner-review item — Enma/Mila:** model/enma/index.php is byte-identical to model/mila/index.php, its document title is “Mila”, and its canonical path is /model/mila/. The legacy importer enumerates all 35 folders by folder slug, so an import can create a separate legacy-review record with slug enma and display name Mila. It remains unpublished and consent-false by default. Do not delete the folder, rename the route, merge records or treat Enma as a separate public profile until the owner confirms whether it is a legacy alias or a distinct person.

## 4. Security and private configuration findings

- The source ZIP contains only tracked files; it contains the safe .env.example and private-directory deny-all .htaccess, but no populated .env, private keys, member records or private gallery files.
- The root rewrite rules deny private configuration and source/tooling directories before the CMS fallback after PR #25.
- The source tree contains no executable-code TODO/FIXME/IMPLEMENT ME markers; remaining “not implemented” statements are explicit documentation of outstanding integrations/acceptance work.
- Duplicate templates and media were retained to avoid breaking imports, routes or historical references.

This is a repository-source audit. It does not inspect untracked cPanel files, populated private configuration, live member data, actual database records or live filesystem permissions.

## 5. Additional profile-card source exposure finding

The homepage contained two separate raw-HTML model selections: twelve VIP cards and twelve additional “Our Models” cards. The /models/ page contained twenty-four directory cards. JavaScript later replaced/removed some cards using the publication-gated profiles-data.php endpoint, but the original names, route links and image URLs remained visible in page source. JavaScript later replaced/removed cards using the publication-gated profiles-data.php endpoint, but the original names, route links and image URLs remained visible in page source and could be read without executing JavaScript. The same 24-record metadata JSON was also publicly served from assets/data/model-search.json.

The follow-up work in [PR #28](https://github.com/awilliam8911/v-prive-website/pull/28):

- Removes static VIP cards, the separate twelve-card homepage “Our Models” selection and the twenty-four directory cards from public HTML; all three grids begin empty and hidden.
- Renders cards only from profiles-data.php after the existing publication, consent, age, safeguarding, clean-media and active-public-photo gates.
- Removes the public model-search.json and moves its historical snapshot to the protected velora-private directory.
- Preserves the 12 VIP selections, 12 homepage “Our Models” selections and 24 curated directory source records in protected example manifests used by the content importer.
- Adds migration 036 and a separate Super Admin `is_homepage_featured` control so homepage selection is independent from VIP feature and directory visibility.
- Seeds the three placement flags only when a profile record is first created; subsequent imports preserve Super Admin changes, manual gallery order, media links and exclusions.
- Limits the public profile API to profiles explicitly selected for at least one public placement; direct but unlisted profile routes are `noindex` and are omitted from sitemap discovery.
- Updates booking and profile-detail selectors to use the same gated API.
- Adds server-rendered canonical, description, robots and Open Graph metadata to dynamic profile and service routes; profiles with no public placement are `noindex`.
- Strips stale VIP/directory cards from existing SQL-backed static-page snapshots before public delivery.
- Removes the duplicate VIP renderer from platform-runtime.js so site.js is the single card renderer.

This preserves all model routes and source data while preventing unpublished profile cards from leaking through the raw homepage or directory HTML. The PR must pass CI before merge.

## 6. Critical sitemap publication-gate finding

The original sitemap.php loaded every URL from sitemap.xml before applying database publication checks. The static seed contained 24 model routes and 10 service routes. That meant model URLs could appear in the public sitemap even when their SQL profile was unpublished, consent was absent, age evidence was incomplete, a public image was unavailable, or a verified withdrawal existed. The later SQL profile query had strong publication gates, but the static seed bypassed them.

The follow-up remediation in [PR #27](https://github.com/awilliam8911/v-prive-website/pull/27):

- Excludes /model/ and /service/ paths from the static sitemap seed.
- Removes the 34 model/service URLs from the static sitemap file.
- Adds service URLs from SQL only when services.status='published'.
- Retains the existing strict SQL profile query, including publication, consent, adult-age, verified safeguarding, clean evidence and active public-photo checks.
- Adds regression assertions so static model/service URLs cannot silently return to the sitemap.
- Adds an explicit denial for direct requests to import-only model source index.php files after the clean-URL redirect rule, so a noncanonical request cannot bypass the gated profile renderer.

The result is fail-closed behavior: if the database is unavailable, the sitemap can still serve ordinary static pages, but it does not leak model or service URLs from the static seed.

## 7. SEO metadata coverage findings still open

A static source scan of the 88 public index pages found:

- 88/88 have document titles.
- 40/88 contain a source-level canonical link; 48 lack one.
- 13/88 contain a source-level meta description; 75 lack one.
- 86/88 contain a robots meta tag; two lack one.
- 0/88 contain source-level Open Graph title/description tags.

The shared JavaScript updates SEO metadata after page load from SQL, but the repository's own SEO crawler fetches HTML with cURL and does not execute JavaScript. Therefore client-side metadata is not sufficient proof of crawler-visible canonical, description or Open Graph coverage. This is a concrete remaining SEO workstream: add server-rendered metadata to dynamic profile/service routes and reliable source/default metadata to static routes, then require the SEO crawler to report zero missing canonical/description findings for the approved public sitemap.

The 35 model source pages already contain canonical links, including the intentional Enma-to-Mila canonical alias. The dynamic profile renderer should derive the visible description from approved profile biography only after its publication/safeguarding gates pass.

## 8. Remaining acceptance boundaries

- Complete the SEO metadata coverage described above and verify the crawler against staging.
- Obtain owner confirmation on the Enma/Mila alias before changing profile identity or route mappings.
- Perform route-by-route browser checks on HostSailor cPanel, including Apache/LiteSpeed rewrite behavior and staging noindex.
- Verify the actual staging database migration state; never import the fresh-install bundle over populated data.
- Verify SMTP or current PHP mail() delivery, cPanel cron jobs, backup/restore, private directory permissions and real upload behavior.
- Complete independent penetration testing/OWASP ASVS verification and owner/legal approval of privacy retention and erasure.
- Keep production untouched until staging acceptance and explicit owner authorization.

## 9. Scope statement

This phase used the complete tracked source ZIP, automated syntax/data/image/security scans across the extracted tree, all available local PHP regression scripts, the repository's successful CI matrix and the MySQL installer workflow. It is materially deeper than a Git tree-only inventory, but it is not a manual semantic review of every line of all 830 files and cannot certify the live cPanel deployment or populated database.
