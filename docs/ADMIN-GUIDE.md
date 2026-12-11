# Velora Privé — Administration Guide

## Access and initial setup
- Open `/admin/login.php` over HTTPS. Initial provisioning is available only while the `admin_users` table is empty.
- The one-time setup key is read from `VELORA_ADMIN_SETUP_KEY`, `VELORA_ADMIN_SETUP_KEY_FILE` (preferred external PHP file), or the protected project-local `velora-private/admin-setup.php` fallback. External file paths must resolve outside the document root and have 0600 permissions. Delete the one-time setup file immediately after the first Super Admin is created; keep the database config file protected.
- New staff accounts receive an initial password set by an authorized administrator and must change it at first sign-in. Passwords must be at least 14 characters.
- Admin sessions expire after 30 minutes of inactivity. Logout revokes the database session.

## Available modules

### Profiles and photographs

After applying migrations 006, 007, 008 and 009, open Import Existing Content in the dashboard (or /admin/import-content.php). Back up the database first. Use its separate idempotent actions to import the eight existing FAQs, ten service routes and existing public-route SEO metadata; then manage FAQs in /admin/faqs.php, services in /admin/services.php, SEO in /admin/seo.php, imported static-page HTML in /admin/static-pages.php, and website appearance in /admin/themes.php. Service cover images can be changed using a local JPEG, PNG or WebP path from the Media Library. The importer discovers every /model/*/index.html route, preserves the original HTML snapshot, registers local gallery files in the media library and links them to the correct profile. It is idempotent and does not overwrite administrator-edited SQL fields.

Imported public routes use Legacy Review. This preserves existing visibility but does not claim that adult identity or written publication consent has been independently verified. New profiles remain drafts until the owner supplies the required evidence. The importer preserves the 24 original models-directory entries and twelve homepage VIP selections. All 35 profile source routes are imported as Legacy Review records and do not automatically become public. The importer seeds the original VIP selections once; subsequent imports preserve the Super Admin's VIP choices and order.

From Profiles, administrators can add and edit records, control directory visibility, feature ordering and publication state, open Photos, and delete a profile from public display. Profile deletion is reversible/soft deletion so enquiry history and audit relationships remain intact.

The Details screen supports adding, editing and removing imported or owner-supplied profile attributes. Removed imported values are marked excluded so repeat imports do not restore them.

The Photos screen supports uploading and attaching images, adding from the media library, replacing the primary photograph, changing the primary image, removing an image from one profile and deleting an unused uploaded copy. Shared assets cannot be deleted while other content records still reference them. Original bundled project assets are retained rather than physically removed.

Profile-context uploads made from the Photos screen are stored under `/uploads/profile-media/`, which is denied by Apache and served only through the publication-gated `/profile-media.php` endpoint. Do not upload a profile photograph from the general media-library form without a profile context; general site media remains publicly accessible. If older profile photographs are still stored in `/uploads/media/`, use the **Move them into protected storage** link on the profile's Photos screen and process each batch until the remaining count reaches zero. The original is retained when it is also referenced by public editorial, service or SEO content.


### Model Badges
Open /admin/profile-badges.php from Profiles. Super Admins can create reusable editorial/promotional labels, select approved styles/icons, control image/profile/VIP/directory visibility, schedule activation, assign multiple badges, and review revision/audit history. Badge labels are not identity, age, consent, image-rights or safeguarding evidence; never use words or styles that imply a verification that has not independently occurred. Existing legacy badge attributes are imported non-destructively by migration 036.

### Homepage translations and navigation
Open Homepage Builder → Homepage translations to manage non-default language section drafts. A draft must be submitted, independently reviewed with MFA and separately published by a different administrator. Editing a published translation preserves the current live snapshot until the replacement is published. The Navigation Builder manages desktop/mobile primary menus, secondary header links and four footer columns; check all breakpoints and keyboard behavior after changing the structure.

### Legacy gallery reconciliation
Open Private Media → Legacy gallery reconciliation. Import each remaining old shared-gallery file to the correct profile only after confirming ownership and mapping. Each import is re-encoded, stored privately, marked pending scan, staff-only and draft; the original remains in place. Do not grant member access until the file is clean, the profile's current consent scope permits member-gallery use, and the individual member grant is explicitly approved.

### CSP report diagnostics
Open Security → CSP report diagnostics to review report-only policy violations. The endpoint stores only bounded, minimized paths/directives and keyed client hashes; it does not store raw IPs or user-agent strings. Configure a private VELORA_CSP_HASH_KEY before enabling retention. Do not enforce CSP until the reports are triaged and desktop/mobile browser tests show all required assets and interactions still work.

### Services
Create, edit and archive service records. New records should remain Draft until their description and commercial claims are owner-approved. Published services can appear in the public booking service selector. The existing static service options remain as a fallback when no SQL services are published.

### Enquiries
Review contact, booking, comment and membership enquiries stored in SQL. Filter by status, open a record, change its workflow status and add private internal notes. The screen does not send replies or confirm bookings. An enquiry is not a confirmed booking.

### Destinations
The first import copies the existing 237-country JSON directory only when the SQL countries table is empty. It preserves the existing status values. The current source has all countries marked Coming Soon. Only set a destination to Available after the business verifies coverage. City records and profile-location associations are not yet populated.

### Cities
Add owner-verified city records under an existing published country. A city cannot be marked Available unless its parent country is already verified Available. If a country loses Available status, its Available cities are automatically moved to Requires Confirmation. No city data is preloaded.

### Profiles
Create and manage SQL profile records as Draft, Published or Archived. Public model route wrappers render through the SQL-backed profile catalogue; publication is fail-closed unless adult age is numerically evidenced, required identity/age/consent/image-release evidence is current and correctly scoped, availability has been reviewed, and an active public photograph exists. The Profile Locations screen associates consented published SQL profiles with published countries/cities; public links are shown only when the country and city are verified Available. The Homepage VIP checkbox and VIP order are independent from generic directory-featured ordering and directory visibility. Super Admin can add or remove a profile from the homepage VIP set and reorder it without changing its directory placement; the public endpoint still excludes any profile that fails the full publication, safeguarding, consent, age, image and availability gates. Migration 042 preserves the twelve established VIP selections and their original order. Do not invent or bulk-import profile details.

### Administrators
Create staff accounts and assign one seeded role. Accounts can be activated, suspended or disabled. Self-modification is blocked, suspended accounts have their sessions revoked, and the last active Super Admin cannot be demoted or suspended. Role changes clear stale individual permission overrides. TOTP MFA, recovery codes, replay protection and audit logging are implemented; central mandatory-MFA policy is configurable but remains disabled until the owner deliberately enables it and verifies administrator enrollment. Email-based password reset uses PHP mail(), so verify real delivery on staging.

### Media Library
Upload public JPEG, PNG or WebP images up to 8 MB and 20 megapixels. Images are decoded and re-encoded to remove embedded metadata. PHP fileinfo and GD with WebP support are required. Files are public by design. Private gallery uploads and delivery are not part of this module.

### Memberships
Create/edit/archive membership plan records and review applications. Benefits and prices must come from the business owner; blank values are allowed. The application status workflow does not expose Active because approval is not proof of payment. All five existing payment methods remain read-only preferences.

### FAQs
Create, edit and archive plain-text FAQ records by enabled language. Published records replace the static FAQ list for that locale; if no published records exist, the existing static FAQ content remains. The public endpoint renders question and answer text without injecting HTML.

### Page Content
The Pages module can convert eligible static routes into CMS-managed pages with ordered sections, draft/published/archived lifecycle, scheduled publication, revision history, rollback as a new revision and safe page duplication (duplicates start as drafts). The server-side CMS route renderer serves published content only; draft/archived pages fall back to the preserved static source. The `/models/` directory and `/language/{slug}/` taxonomy routes remain data-driven catalogue routes rather than ordinary CMS pages. Manage model listings through Profiles and approved language attributes; these routes deliberately stay outside generic page duplication and editing.

### SEO Metadata
Manage titles, descriptions, canonical paths, robots directives and Open Graph fields for existing routes. For database-backed model and service pages, the PHP route renderer now emits published SEO metadata in the initial HTML response, including canonical, robots, Open Graph and Twitter-card tags; route-level approved metadata takes precedence over safe profile biography/service-description fallbacks. Legacy PHP page routes now emit title, description, robots, absolute canonical, Open Graph and Twitter metadata in the initial response through the shared static SEO helper. Published Super Admin route overrides take precedence, and staging/development/test environments are forced to noindex. The browser script remains an enhancement, not the source of SEO metadata. Run the internal SEO crawler against staging after publishing and review every missing-description, missing-canonical, off-origin-canonical and duplicate-title issue. Do not invent claims, prices, availability, reviews or legal promises.

### Admin Sessions
Security administrators can review the 100 most recently active admin sessions and revoke sessions that should no longer be valid. Session tokens and IP hashes are never displayed; the current session cannot be revoked from this screen.

### Audit History and System Health
Audit History is read-only and searchable. System Health shows limited runtime, database, extension and media-storage checks without exposing credentials or infrastructure paths.

## Important boundaries
- Member accounts are SQL-backed and remain separate from administrator authentication. Existing private JSON accounts are imported once by migration 005 with password hashes preserved and the original archived privately. The private gallery uses profile-scoped SQL grants and protected storage. The former shared gallery directory is no longer exposed to all signed-in members. The Legacy Gallery Reconciliation tool imports old files as re-encoded, staff-only, draft records with pending scan status; it preserves originals and does not create member grants. Staff must review scan status, current consent scope and explicit member access before release. The member login-attempt limiter remains filesystem-backed and single-host; multi-host deployments require a shared atomic store.
- The Pages CMS, homepage section builder, responsive navigation locations and footer columns are Super Admin-managed. Homepage translations have draft, independent MFA review and separate MFA publication; the last published translation remains visible while a replacement draft is edited. Mobile primary navigation, secondary header links and four footer columns have independent menu locations. Full human-reviewed translation coverage and reciprocal hreflang across every route still require owner/editor review.
- Model badges are editorial/promotional labels only. They cannot prove identity, age, consent, image rights or safeguarding verification. Use the dedicated Badge Manager and preserve evidence-backed safeguards independently.
- There is no payment gateway or card processing. Cryptocurrency, Visa/Mastercard, Bank Transfer, Zelle and PayPal remain preference choices only.
- Encrypted local backups and optional S3-compatible replication are implemented, but provider credentials, retention/lifecycle and a witnessed restore rehearsal remain hosting-operator tasks. Use cPanel/phpMyAdmin for the initial staging backup and verify restores in a separate database before production.
- Do not publish legal identity, contact, location availability, testimonials, profile information, prices or membership benefits without owner verification.



## Administrator password recovery
- The admin login page links to `/admin/forgot-password.php`.
- Recovery responses do not reveal whether an administrator email exists. Requests are throttled using the existing hashed email/IP login-attempt mechanism.
- Reset tokens are generated with cryptographic randomness, stored only as SHA-256 hashes, expire after 30 minutes, and are single-use. A new request invalidates previous unused tokens for that administrator.
- The reset link is sent with PHP `mail()` using the configured sender and a strict allowlist of the production/staging hostnames. If mail delivery cannot be initiated, the token is invalidated and no reset link is exposed on screen.
- Completing a reset requires a 14-character password, consumes all outstanding reset tokens, revokes active administrator sessions, and records an audit event.
- Apply `database/migrations/004_admin_password_resets.sql` on existing installations using the CLI migration runner. Confirm actual mail delivery on staging before relying on recovery operationally.

## Public contact channels

The Contact Channels screen is permission-gated by settings.manage. It lets an authorised administrator configure approved WhatsApp, Telegram, Instagram, Facebook and LinkedIn links. Values are blank unless the business supplies them. Phone numbers and usernames are normalised and social URLs are restricted to their official HTTPS hosts. Changes are audited. The public contact-channels-data.php endpoint exposes only these explicitly public keys; it never returns sensitive site_settings values. The frontend falls back to the existing contact-channels.json file if the SQL endpoint is unavailable.
\n## Website appearance and themes\n\nAfter applying `009_super_admin_website_themes.sql`, the Super Admin can open `/admin/themes.php` from the dashboard or website settings. The original current design is `classic` and remains the default. `discovery-noir` and `concierge-ivory` are optional CSS-only themes inspired by the benchmarks’ broad directory discovery and curated concierge patterns. The public endpoint returns only the allowlisted theme key; staff roles cannot activate themes. Switching themes does not modify content, profile/photo records, routes, booking data or payment preferences.\n