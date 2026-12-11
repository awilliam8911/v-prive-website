# Unified PHP Public Route Migration

## Scope

This release converts the public route entry pages from static `index.html` files to PHP entry files without rewriting their page markup. The 88 converted pages comprise:

- 35 model profile source pages under `model/*/index.php`.
- 26 language landing pages under `language/*/index.php`.
- 10 service detail pages under `service/*/index.php`.
- 17 other public pages, including the homepage, booking, contact, FAQ, membership, directory, legal and editorial routes.

The converted files were audited for embedded PHP opening tags and direct `.html` links before migration. They remain page markup served through the PHP handler; they do not contain executable page-specific PHP logic.

## Intentionally retained HTML

Only five HTML files remain in the repository:

- `404.html`: Apache's custom error document.
- `uploads/brand/index.html` and `uploads/media/index.html`: upload-directory placeholders. Those folders have their own rules that disable directory listings and deny script execution.
- `docs/legacy/homepage-snapshots/index-copy.html` and `index-copy-2.html`: preserved historical homepage snapshots, moved out of the public route root. The root Apache rules deny direct access to `docs/`.

These are not active public page routes.

## URL compatibility

- Apache uses `DirectoryIndex index.php index.html`, preferring the new PHP entry files.
- Direct requests to `index.php` are redirected to the clean directory URL.
- Legacy `index.html`, `index.htm` and `.html` page requests retain 301 redirects to clean URLs.
- Existing clean URLs remain unchanged.
- The custom `404.html` document is excluded from the generic HTML redirect.

## Importer and database compatibility

The content importers now read the PHP route files. They deliberately preserve legacy `.html` values in existing database source identifiers such as `profile_source_pages.source_path`, `service_source_pages.source_path` and `static_page_sources.source_path`. This avoids creating duplicate imported records or detaching existing snapshots merely because the physical route filename changed.

The profile runtime continues to enforce SQL publication, consent, age and safeguarding checks. A PHP source file is import material; it is not a bypass around publication controls. The service runtime continues to respect SQL publication status.

The legacy `/models/` directory and all 26 `/language/{slug}/` taxonomy routes are now served by `profile-directory.php`, which uses the same shared publication-gated SQL catalogue as `profiles-data.php`. The original `models/index.php` and `language/*/index.php` files remain design templates only: the renderer replaces every profile card from approved SQL records before sending HTML, and returns an empty noindex 503 response if the catalogue cannot be trusted. Direct renderer requests are denied, localized `/xx/models/` and `/xx/language/{slug}/` aliases use the same renderer, and the browser static-page hydrator/importer is prevented from restoring legacy static cards. The static page editor and page control centre exclude these taxonomy routes; manage them through profile publication and language attributes instead.

Profile photographs are no longer emitted as direct filesystem URLs. The profile API, directory renderer and profile detail renderer return `/profile-media.php?slug={slug}&id={mediaId}`; that endpoint rechecks published status, consent, adult-age attributes, all four current safeguarding evidence records, withdrawal status, public media visibility and clean evidence scans before streaming an image. Direct HTTP access is denied for the legacy `/assets/uploads/2025/01/` and `/assets/uploads/2026/` photo folders and the new `/uploads/profile-media/` upload folder. Profile-context uploads from the media manager go to the protected folder; general site media uploads remain in `/uploads/media/`. The Super Admin Photos screen includes a batched migration for older profile-linked `/uploads/media/` assets, duplicating shared editorial media rather than breaking its other uses.

## Deployment notes

Upload the release as a complete project snapshot, preserving the existing project-local `velora-private/` configuration and approved media. The PHP-first directory index means the new entry files take precedence even if a previous deployment's old `index.html` files remain on disk; the legacy extension redirects remain enabled. Verify the staging site before considering any manual cleanup of old files.

The deployment remains cPanel/File Manager compatible and does not require Terminal, SSH, Node or Composer on the host.
