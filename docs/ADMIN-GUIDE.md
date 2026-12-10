# Velora Privé — Administration Guide

## Access and initial setup
- Open `/admin/login.php` over HTTPS. Initial provisioning is available only while the `admin_users` table is empty.
- The one-time setup key is read from `VELORA_ADMIN_SETUP_KEY`, `VELORA_ADMIN_SETUP_KEY_FILE` (preferred external PHP file), or the protected project-local `velora-private/admin-setup.php` fallback. External file paths must resolve outside the document root and have 0600 permissions. Delete the one-time setup file immediately after the first Super Admin is created; keep the database config file protected.
- New staff accounts receive an initial password set by an authorized administrator and must change it at first sign-in. Passwords must be at least 14 characters.
- Admin sessions expire after 30 minutes of inactivity. Logout revokes the database session.

## Available modules

### Profiles and photographs

After applying migrations 006, 007, 008 and 009, open Import Existing Content in the dashboard (or /admin/import-content.php). Back up the database first. Use its separate idempotent actions to import the eight existing FAQs, ten service routes and existing public-route SEO metadata; then manage FAQs in /admin/faqs.php, services in /admin/services.php, SEO in /admin/seo.php, imported static-page HTML in /admin/static-pages.php, and website appearance in /admin/themes.php. Service cover images can be changed using a local JPEG, PNG or WebP path from the Media Library. The importer discovers every /model/*/index.html route, preserves the original HTML snapshot, registers local gallery files in the media library and links them to the correct profile. It is idempotent and does not overwrite administrator-edited SQL fields.

Imported public routes use Legacy Review. This preserves existing visibility but does not claim that adult identity or written publication consent has been independently verified. New profiles remain drafts until the owner supplies the required evidence. The importer preserves the 24 original models-directory entries and four homepage VIP cards. The other seven profile routes remain individually accessible but are not automatically promoted into either curated list.

From Profiles, administrators can add and edit records, control directory visibility, feature ordering and publication state, open Photos, and delete a profile from public display. Profile deletion is reversible/soft deletion so enquiry history and audit relationships remain intact.

The Details screen supports adding, editing and removing imported or owner-supplied profile attributes. Removed imported values are marked excluded so repeat imports do not restore them.

The Photos screen supports uploading and attaching images, adding from the media library, replacing the primary photograph, changing the primary image, removing an image from one profile and deleting an unused uploaded copy. Shared assets cannot be deleted while other content records still reference them. Original bundled project assets are retained rather than physically removed.

Profile-context uploads made from the Photos screen are stored under `/uploads/profile-media/`, which is denied by Apache and served only through the publication-gated `/profile-media.php` endpoint. Do not upload a profile photograph from the general media-library form without a profile context; general site media remains publicly accessible. If older profile photographs are still stored in `/uploads/media/`, use the **Move them into protected storage** link on the profile's Photos screen and process each batch until the remaining count reaches zero. The original is retained when it is also referenced by public editorial, service or SEO content.


### Services
Create, edit and archive service records. New records should remain Draft until their description and commercial claims are owner-approved. Published services can appear in the public booking service selector. The existing static service options remain as a fallback when no SQL services are published.

### Enquiries
Review contact, booking, comment and membership enquiries stored in SQL. Filter by status, open a record, change its workflow status and add private internal notes. The screen does not send replies or confirm bookings. An enquiry is not a confirmed booking.

### Destinations
The first import copies the existing 237-country JSON directory only when the SQL countries table is empty. It preserves the existing status values. The current source has all countries marked Coming Soon. Only set a destination to Available after the business verifies coverage. City records and profile-location associations are not yet populated.

### Cities
Add owner-verified city records under an existing published country. A city cannot be marked Available unless its parent country is already verified Available. If a country loses Available status, its Available cities are automatically moved to Requires Confirmation. No city data is preloaded.

### Profiles
Create and manage SQL profile records as Draft, Published or Archived. Publishing requires a documented adult-status statement, written publication consent and an explicit availability status. Do not invent or bulk-import profile details. Existing public profile pages remain static and are not yet rendered from this table. The Profile Locations screen associates consented published SQL profiles with published countries/cities; public links are shown only when the country and city are verified Available and the existing static profile route is present.

### Administrators
Create staff accounts and assign one seeded role. Accounts can be activated, suspended or disabled. Self-modification is blocked, suspended accounts have their sessions revoked, and the last active Super Admin cannot be demoted or suspended. Role changes clear stale individual permission overrides. Email-based administrator password reset is implemented with migration 004; verify mail delivery on staging. MFA is not yet implemented.

### Media Library
Upload public JPEG, PNG or WebP images up to 8 MB and 20 megapixels. Images are decoded and re-encoded to remove embedded metadata. PHP fileinfo and GD with WebP support are required. Files are public by design. Private gallery uploads and delivery are not part of this module.

### Memberships
Create/edit/archive membership plan records and review applications. Benefits and prices must come from the business owner; blank values are allowed. The application status workflow does not expose Active because approval is not proof of payment. All five existing payment methods remain read-only preferences.

### FAQs
Create, edit and archive plain-text FAQ records by enabled language. Published records replace the static FAQ list for that locale; if no published records exist, the existing static FAQ content remains. The public endpoint renders question and answer text without injecting HTML.

### Page Content
The Pages module can convert an existing static route into a CMS-managed route. Edit the page title/body, then add ordered heading, paragraph, list, button or image sections. Publishing replaces only that route's main content; the shared header/footer remain. Draft or archived CMS pages fall back to the original static HTML. Every save creates a revision. The editor currently manages the default language; do not publish until the entire route has been reviewed on staging. The `/models/` directory and `/language/{slug}/` taxonomy routes are not static CMS pages: their original files are layout templates only, and their cards are rebuilt from the SQL catalogue after publication, age, consent, image and safeguarding checks. Manage those listings through Profiles and approved language attributes; the static page editor and translation editor deliberately exclude these routes.

### SEO Metadata
Manage titles, descriptions, canonical paths, robots directives and Open Graph fields for existing routes. For database-backed model and service pages, the PHP route renderer now emits published SEO metadata in the initial HTML response, including canonical, robots, Open Graph and Twitter-card tags; route-level approved metadata takes precedence over safe profile biography/service-description fallbacks. Other static HTML routes still depend on their source-level head metadata, with the global script as a browser enhancement rather than a crawler guarantee. Run the internal SEO crawler against staging after publishing and review every missing-description, missing-canonical, off-origin-canonical and duplicate-title issue. Do not invent claims, prices, availability, reviews or legal promises.

### Admin Sessions
Security administrators can review the 100 most recently active admin sessions and revoke sessions that should no longer be valid. Session tokens and IP hashes are never displayed; the current session cannot be revoked from this screen.

### Audit History and System Health
Audit History is read-only and searchable. System Health shows limited runtime, database, extension and media-storage checks without exposing credentials or infrastructure paths.

## Important boundaries
- Member accounts are now SQL-backed and remain a separate authentication system from SQL administrator accounts. Existing private JSON accounts are imported once by migration 005 with password hashes preserved; the original file is archived privately. The private gallery and member login-attempt limiter remain filesystem-backed.
- The Pages CMS can manage selected route body content; original static HTML remains the fallback. The translation catalog is an admin editing foundation but is not yet wired throughout public pages. SEO metadata is applied client-side, and most profile pages remain static.
- There is no payment gateway or card processing. Cryptocurrency, Visa/Mastercard, Bank Transfer, Zelle and PayPal remain preference choices only.
- Database backups and restore operations are not managed from this dashboard. Use cPanel/phpMyAdmin backup procedures and verify restores on a separate staging database.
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