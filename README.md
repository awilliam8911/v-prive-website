# Velora Privé — cPanel website template

A static HTML and vanilla JavaScript public website with PHP endpoints and a MySQL/MariaDB-backed administration area. It requires no WordPress, frontend framework, Node.js build, Docker or Redis. It is designed for Apache/cPanel shared hosting; PHP 8.5+ is recommended; CI checks supported PHP 8.3, 8.4, 8.5 and 8.6. PHP 8.1 is end-of-life and must not be used for production.

## Deploy to cPanel

1. In cPanel Domains, confirm the domain document root. Upload the contents of this folder, including hidden files such as .htaccess, into that document root.
2. In MultiPHP Manager, select PHP 8.5 or 8.6 (PHP 8.4 is an acceptable fallback while security support remains active). Confirm PDO MySQL, fileinfo and GD/WebP support are available.
3. Create a dedicated MySQL database and user. Import database/schema.sql and database/seed.sql through phpMyAdmin. Apply migrations 002–029 in numerical order through the CLI migration runner or phpMyAdmin SQL tab. Existing installations must inspect migration 006 before applying it: if `profiles.is_directory_visible` and all four import tables already exist, skip 006; if the state is partial, stop and inspect rather than rerunning its non-idempotent ALTER TABLE. Use the shipped project-local velora-private/ directory: set it to 0700, copy velora-private/database.example.php to database.php, enter credentials privately, and set database.php to 0600. The application loads this path by default and refuses overly broad permissions. Verify /velora-private/ and /velora-private/database.php return 403 or 404 before adding credentials.
4. In includes/contact-config.php, enter the recipient and sender addresses with mailboxes you control on the domain. Configure SPF and DKIM and test delivery. Public enquiries are stored in SQL first; email notification is separate. The forms return an error when mail is not configured.
5. Issue an SSL certificate in cPanel. After HTTPS works, turn on Force HTTPS Redirect in Domains.
6. Verify Apache .htaccess overrides and mod_rewrite are enabled. They provide clean directory URLs and redirect explicit .html requests. If the host returns an HTTP 500, ask which directive it rejected before changing the rules.
7. Replace the privacy notice operator details and confirm its data, retention, legal basis, and third-party descriptions match your actual business.

## Booking and enquiries

- The booking form accepts a profile, service, preferred date/time, duration, general area, and reply details. A request is not a confirmed booking; the team must confirm availability and quote. The CRM supports owner-configured service concurrency, staff/room/vehicle/equipment resource capacity, buffer windows and blackout periods after migration 025.
- Model pages link to the booking form with the profile preselected. The models directory supports the fields already in the project (language, gender, service), search, and sorting.
- Optional location, availability, and profile badges appear when those fields have verified values in assets/data/model-search.json. All booking and membership prices are private and must never be published as numeric amounts. Public profile metadata must not contain price, rate, fee or currency fields.
- Optional direct messaging links are controlled by assets/data/contact-channels.json. Enter the business WhatsApp number in international digits and/or a Telegram username only when those channels are active.
- Public forms use server-side validation, a session-bound CSRF token, a honeypot, a short hashed-IP submission throttle and SQL persistence. If SQL storage fails, the form reports an unavailable state rather than silently treating an untracked request as received. Configure includes/contact-config.php for email notifications.


## SQL administration

The administration area is available at /admin/login.php after database installation and one-time Super Admin provisioning at /admin/setup.php. Copy `velora-private/admin-setup.example.php` to `velora-private/admin-setup.php`, insert a unique random secret of at least 32 characters, and set it to 0600 (parent directory 0700). This project-local path is the approved default. Delete admin-setup.php immediately after provisioning. New staff accounts must change their initial password at first sign-in.

Current permission-gated modules include services, enquiries, destinations/cities, profiles and profile locations, administrators/roles, public media uploads, individual profile photograph and attribute management, memberships, FAQs, SEO metadata, audit history, system health and admin sessions. /admin/import-content.php provides an idempotent import of the existing profile routes and their local gallery photographs after migration 006. The public country directory and booking service selector can read published SQL data. The content importer migrates existing FAQs, SEO metadata, ten service routes and eligible static-page HTML as well as profile content. It discovers all 35 existing /model/*/index.html routes, stores source snapshots and links original gallery assets to profile records. Imported Legacy Review records are not returned by public profile routes, directory data or homepage VIP cards until an authorized administrator records numeric adult-age evidence, written publication consent, reviewed availability and an active public photograph. The original 24 curated models-directory cards are preserved. The homepage VIP feature section on the current release candidate contains exactly twelve owner-selected profiles: Angel, Anna, Chloe, Ella, Emily, Emma, Jenny, Lizzy, Monica, Nicole, Nina and Tina. A dedicated targeted importer refreshes only those twelve profiles and their matching galleries; administrators can add other profiles, control directory visibility, manage each photograph and soft-delete profiles. The static-page editor manages imported page HTML; interactive routes remain with their dedicated managers. The Super Admin can choose the original default design or activate either of two benchmark-informed themes from /admin/themes.php; the original design remains the default. Migration 015 adds structured header/footer configuration with separate draft and published snapshots, revision history and rollback at /admin/site-chrome.php. Navigation and homepage sections are managed through /admin/site-builder.php; existing routes are seeded into the SQL menus without deleting the static fallback. The public runtime renders the published navigation, enquiry CTA and structured footer using safe DOM APIs; the existing five payment methods and exact published address remain intact. Header search and language selection stay disabled until a working search index and complete reviewed route translations are available. Migration 016 adds draft/review/approved/published states for translation keys; public runtime and API output only published translations. Member account authentication and records are SQL-backed after migration 005; existing JSON accounts are imported once and the source is archived in protected storage. Member-area administrators remain separate from Super Admin identities.

SEO metadata can be managed for existing static routes and is hydrated by the global script after page load. Migration 026 adds a configurable internal SEO crawler with HTTP, title, description, canonical and duplicate-title diagnostics; configure it for staging before scheduling. Google Search Console integration and full localized hreflang route coverage remain separate. Media uploads support public JPEG, PNG and WebP only. The page CMS can edit an existing route's main content using versioned plain-text body copy and structured sections; it does not automatically import static copy and should be previewed on staging before publishing. Translation catalogs and parts of the public translation runtime exist, but full route coverage, approval workflow, translated header/footer variants, reciprocal hreflang and localized sitemaps remain incomplete. Private media and member-specific SQL gallery access are implemented separately from the legacy shared file gallery; migrate and review legacy files before relying on member-level access. Private uploads remain quarantined until a clean scan is recorded. An optional ClamAV daemon worker (`scripts/scan-private-media.php`) supports local Unix socket/loopback scanning when HostSailor provides clamd; otherwise the independent manual-scan workflow remains available. Database and file backups are now encrypted at rest using libsodium secretstream. Optional S3-compatible off-site replication uses AWS Signature Version 4 with bounded retry scheduling; configure `velora-private/backup-remote.php` from the shipped example and schedule `scripts/sync-remote-backups.php` through cPanel Cron Jobs. Back up `backup-encryption.key` separately. Provider credentials, bucket lifecycle/retention, remote restore rehearsal and host Cron execution remain staging/owner acceptance work. See docs/PLATFORM-OPERATIONS.md and docs/audit/SUPER-ADMIN-BLUEPRINT-STATUS.md for the current gap register. Do not treat a dashboard link as evidence that a workflow is fully integrated unless its acceptance tests pass.

## Membership and private gallery

The membership page presents monthly and annual enquiry options and accepts applications for either plan. No numeric prices or rate information are displayed publicly; all prices and commercial terms are handled privately. Membership plan amounts, where entered, are administrator-only and must never be exposed through public pages or endpoints. Member accounts are invitation-only; there is no public registration, checkout, subscription billing, or card-data collection.

1. Set `VELORA_SETUP_KEY` privately in the hosting environment to a unique random secret of at least 32 characters for the separate member-area administrator setup. Do not publish or reuse it.
2. Set `VELORA_PRIVATE_DIR` to a writable absolute path outside the domain document root. This directory is used for protected gallery files, rate-limit data and the one-time legacy member-account archive.
3. Visit `/member-setup.php` over HTTPS and create the first member-area administrator with a unique password of at least 12 characters. This account is separate from the SQL Super Admin created at `/admin/setup.php`.
4. Remove image location metadata before upload, then place approved .jpg, .jpeg, .png, or .webp images into the private directory's gallery subfolder using cPanel File Manager. The legacy file-based gallery remains available to existing signed-in members. New SQL private-gallery items use explicit member-to-profile grants and current verified gallery-scope consent. Audit and migrate legacy shared files before relying on member-specific permissions.
5. Create member accounts through the member-area administration screen and share temporary passwords through a separate secure channel. Member accounts are stored in SQL; do not edit the archived JSON file. Members can change their passwords after signing in.

No payment processing or checkout endpoint is included. The five existing payment methods are preference options only; instructions are shared privately after the request and terms are confirmed. Never collect or store payment card data in these PHP forms.

## Live chat (tawk.to)

The site includes a privacy-conscious tawk.to launcher on every page. It does not load the third-party widget during ordinary browsing; it loads only after a visitor selects “Start live chat.” The widget is disabled until account IDs are configured.

1. Create the site property and chat widget in your tawk.to account.
2. Enable the widget consent form in tawk.to, add the privacy-policy link, and set the widget availability and offline behavior. The widget uses cookies and browser storage once loaded.
3. Copy the Property ID and Widget ID from Administration → Chat Widget. Set `enabled` to `true` and enter both IDs in `assets/data/live-chat.json`.
4. Confirm that the `tawk.to` data processing and retention details in `privacy-policy/` match your account settings and business practices. Test the launcher on desktop and mobile, including declining the tawk.to consent prompt and the offline state.

## Before publishing

- The files in assets/data/model-search.json are blank metadata slots. Fill location, current availability, and badge values only after the business verifies them. Booking and membership pricing remains on request; clear availability promptly when schedules change.
- Check every profile, service description, testimonial, image, and usage right. The site keeps the existing sample profile content and does not verify those claims.
- Review privacy-policy/ for the actual legal operator, hosting/email providers, retention schedule, and any analytics or embedded third-party content. It is a template notice, not legal advice.
- Add real social/messaging contacts in the JSON config or remove those channels. No competitor contact details are copied.
- If the business content or jurisdiction requires age assurance, configure a suitable provider and obtain current legal advice. A simple “I am 18” checkbox is not age verification.

## Project map

- index.html, services/, models/, model/, service/, language/, and blog/: public pages and profiles.
- booking/, faq/, membership/, login/: enquiry and discovery pages.
- send-message.php: validated mail handler for contact, booking, membership, and comment forms.
- member-auth.php, member-setup.php, member-area.php, private-gallery.php: member access, account setup, and protected image delivery.
- includes/: protected configuration and shared PHP logic.
- assets/theme/velora-features.*: reusable enhancements, responsive page styling, search, and filter behavior.
- assets/data/: editable profile metadata and contact channels.
- .htaccess: clean URLs, denied directory listing, response headers, and static asset caching.


Administrator MFA is individually available and can now be enforced centrally. After migration 027, enable the policy at `/admin/security-policy.php` from a Super Admin account that has already enrolled MFA. The policy is off by default to avoid unexpected administrator lockout; back up the MFA encryption key and recovery codes before enabling.


Anonymous analytics are opt-in. Visitors can allow or reject aggregate page-view and funnel events, and change their choice in the footer. Successful booking, membership and contact submissions are recorded only after storage succeeds and only when analytics consent is accepted. Events contain route, locale and event type only; no session IDs or form contents. Super Admin funnel reports are available under Platform Operations → Analytics.


CMS page localization supports language-prefixed routes, translated slugs and section JSON, reviewed/published translation states, translated navigation and header/footer labels, canonical/hreflang metadata and localized sitemap alternates. Configure enabled languages and translations in Super Admin; only published translations are served, with default-language fallback. Apache locale routes use the safe `localized-route.php` resolver.
