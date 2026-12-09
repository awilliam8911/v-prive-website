# Release Checklist — Velora Privé

Use this checklist on the staging copy before production deployment. Deploy only the exact reviewed release-candidate commit after its pull request is approved; do not assume the current main branch or a merged commit is already deployed. Keep production and member records backed up.

## Owner-approved content that must be preserved

- [ ] All five current payment methods remain in the booking form: Cryptocurrency, Visa/Mastercard, Bank Transfer, Zelle and PayPal.
- [ ] All five current payment methods remain in the membership form: Cryptocurrency, Visa/Mastercard, Bank Transfer, Zelle and PayPal.
- [ ] All five footer payment marks remain; the caption explains that payment preferences are arranged privately and does not imply on-site processing.
- [ ] The currently published address remains unchanged.
- [ ] No profile availability, location, badge, testimonial, rate, or coverage claim is invented.
- [ ] CI public-pricing guard passes; no numeric prices appear in public HTML/JSON or public data endpoints, and administrator-only plan amounts are not exposed.

## Hosting and deployment

- [ ] Confirm the domain document root and that the site is deployed to the intended host.
- [ ] Confirm Apache/cPanel and PHP 8.5 or newer are active (PHP 8.4 is an acceptable fallback while security-supported); verify PDO MySQL and fileinfo, plus GD/WebP for media uploads.
- [ ] Confirm `.htaccess` overrides, `mod_rewrite`, and `mod_headers` work on the host.
- [ ] Confirm HTTPS works and Force HTTPS Redirect is enabled.
- [ ] Use the approved project-local `velora-private/` directory shipped in the ZIP. Set directory mode 0700 and populated PHP files mode 0600; verify both root and nested `.htaccess` deny direct web access before adding secrets.
- [ ] Verify directory/file permissions and direct URL denial for protected storage.
- [ ] Back up the current site and protected member data before deployment.
- [ ] Deploy the exact reviewed `main` commit to staging first; do not use production member records for tests.

## Secrets and member access

- [ ] Set `VELORA_SETUP_KEY` for the existing member-account setup only if that legacy flow remains enabled; it is separate from SQL administrator provisioning.
- [ ] Copy `velora-private/admin-setup.example.php` to `admin-setup.php`, add a unique 32+ character secret, set mode 0600, and delete the populated file immediately after creating the first administrator.
- [ ] Copy `velora-private/database.example.php` to `database.php`, add database credentials privately, and set mode 0600. The application uses this project-local file by default.
- [ ] Never commit the setup key or member records; do not paste secrets into GitHub issues, PR comments, or chat.
- [ ] Create the first administrator over HTTPS.
- [ ] Test invalid login, rate limiting, valid login, session timeout, logout, and password change.
- [ ] Test that malformed member JSON fails closed and cannot enable first-admin setup.
- [ ] Test unauthenticated access to `private-gallery.php` and verify path traversal/symlink attempts return no file.
- [ ] Verify member gallery files are stored outside the public document root where possible.

## Enquiries and booking

- [ ] Verify `includes/contact-config.php` contains mailboxes controlled by the business.
- [ ] Submit a contact enquiry and confirm actual inbox delivery.
- [ ] Submit booking and membership enquiries and confirm the full request details arrive.
- [ ] Test missing/invalid fields, invalid date, invalid profile slug, invalid payment method, and missing consent.
- [ ] Test CSRF token expiry and invalid tokens.
- [ ] Test the honeypot and the submission throttle.
- [ ] Confirm protocol-relative `return_to` values are rejected.
- [ ] Confirm no card details, bank credentials, wallet keys, or passwords are collected by the public forms.
- [ ] Verify SPF and DKIM with the mail provider and test spam-folder behavior.

## Locations and profile data

- [ ] Before public profile or VIP publication, verify a numeric age attribute of at least 18, recorded consent, reviewed availability, an active public photo, and current clean/verified identity, age, written-consent and image-release evidence. The written-consent and image-release scope must explicitly name “public profile”, “public website” or “VIP homepage”.

- [ ] Review each country status with the operator; retain Coming Soon until actual coverage is confirmed.
- [ ] Use Requires Confirmation when an enquiry needs manual availability verification.
- [ ] Add city-level and profile-location relationships only after the business supplies verified source data.
- [ ] Confirm the admin account can add/edit/remove countries and save changes.
- [ ] Confirm duplicate country codes and invalid status values are rejected.
- [ ] Verify search, region filters, pagination, featured locations, and empty/error states on desktop and mobile.

## Accessibility, privacy, and performance

- [ ] Test navigation using keyboard only, including focus containment, Escape, and focus return.
- [ ] Test screen-reader names, form labels, error messages, and status announcements.
- [ ] Test responsive layout at common mobile, tablet, and desktop widths.
- [ ] Run Lighthouse and record Performance, Accessibility, Best Practices, and SEO scores.
- [ ] Review third-party translation and optional chat behavior and privacy disclosures.
- [ ] Review CSP/HSTS compatibility before enabling host-level policies.
- [ ] Verify legal operator, privacy contact, data retention, and third-party statements while preserving the current address as instructed.

## Final approval

- [ ] GitHub Actions checks pass on the final PR head.
- [ ] Staging smoke tests pass.
- [ ] Security review findings are closed or explicitly accepted.
- [ ] Owner approves the final PR diff.
- [ ] Owner authorizes merge to main.
- [ ] Owner authorizes production deployment.
- [ ] Post-deployment smoke tests and rollback plan are completed.

**Release status:** Not ready until all staging, security, backup, legal/content and owner-approval gates above are evidenced. GitHub CI passing is necessary but not sufficient. A merged main branch is not a hosting deployment.


## Database installation and cutover (new blocking section)

- [ ] Create a separate staging MySQL/MariaDB database and restricted database user in cPanel.
- [ ] Back up staging files and data before schema import.
- [ ] Import `database/schema.sql` then `database/seed.sql` through phpMyAdmin.
- [ ] Apply every incremental migration 002–020 in numeric order after the baseline schema/seed import. Use phpMyAdmin's SQL tab for the no-Terminal cPanel workflow; the CLI runner is optional and must never be exposed over HTTP. Inspect migration history first and do not blindly rerun migration 006 on a partial installation. Migration 001 is the baseline schema, not an additional incremental import.
- [ ] Configure `velora-private/database.php` in the uploaded project-local directory; confirm directory mode 0700, file mode 0600, and HTTP denial before adding credentials.
- [ ] Verify PHP PDO MySQL extension and database connectivity on staging.
- [ ] Verify all expected tables, foreign keys, indexes, baseline roles, five languages and five payment preferences.
- [ ] Test migration runner on a restored staging copy and verify checksum behavior.
- [ ] Test database-backed Super Admin provisioning, login, role/permission checks, first-login password change, last-Super-Admin safeguards and audit logging.
- [ ] Run the reviewed content imports after migrations 006–020 and compare route counts, source snapshots, media assets and profile-photo relationships. For the VIP update, use only **Refresh the 12 VIP profiles only** for Angel, Anna, Chloe, Ella, Emily, Emma, Jenny, Lizzy, Monica, Nicole, Nina and Tina; do not run a full catalogue refresh for this task.
- [ ] Confirm all 35 profile routes are accounted for, the original 24 directory entries and four homepage VIP cards remain intact, and the other seven routes are not silently added to curated lists.
- [ ] Test adding, editing, soft-deleting/restoring and publishing profiles; verify consent, numeric adult-age evidence, four current clean/verified safeguarding evidence types, reviewed availability and approved public-photo requirements.
- [ ] Test adding, replacing, reordering, removing and deleting individual profile photographs; verify public profile routes and directory cards update from SQL.
- [ ] Test editing and removing imported profile attributes (age display, measurements, country, languages, services and appearance); rerun the importer and verify owner edits/exclusions remain intact.
- [ ] Import the 237-country JSON directory separately through /admin/locations.php; preserve all Coming Soon statuses.
- [ ] Continue the separate reviewed migration of services, FAQs, page content, SEO, translations and other static website records.
- [ ] Convert each dashboard-managed module to transactional PDO CRUD with server-side permission checks.
- [ ] Test database outage, duplicate submissions, concurrent edits, backup, restore and rollback.
- [ ] Keep existing public routes, approved address and all five payment methods unchanged during cutover.
- [ ] Do not merge or deploy until staging verification and owner approval.
\n- [ ] Confirm `appearance.theme` is seeded as `classic` and the original current design remains the default.\n- [ ] Verify only the Super Admin can switch to `discovery-noir` or `concierge-ivory`; verify the public pages load the chosen theme without changing content, routes, profiles, photographs or payment preferences.\n- [ ] Switch back to `classic` and verify the original appearance is restored exactly.\n