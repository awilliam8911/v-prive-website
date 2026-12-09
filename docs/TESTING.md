# Velora Privé — Testing Guide

## Automated CI
GitHub Actions runs PHP 8.1, 8.4 and 8.5, checks JavaScript syntax, executes the PHP regression suite and validates project data. It checks PHP syntax, JavaScript syntax, the PHP regression tests and JSON/protected-content validation.

Run the following from the repository root:
```sh
find . -type f -name '*.php' -not -path './.git/*' -print0 | while IFS= read -r -d '' file; do php -l "$file" || exit 1; done
find assets -type f -name '*.js' -print0 | while IFS= read -r -d '' file; do node --check "$file" || exit 1; done
php tests/member-storage-test.php
php tests/member-sql-test.php
php tests/form-redirect-test.php
php tests/database-schema-test.php
php tests/admin-services-test.php
php tests/admin-enquiries-test.php
php tests/admin-locations-test.php
php tests/admin-cities-test.php
php tests/admin-profiles-test.php
php tests/admin-profile-locations-test.php
php tests/admin-users-test.php
php tests/admin-media-test.php
php tests/admin-memberships-test.php
php tests/admin-audit-health-test.php
php tests/admin-sessions-test.php
php tests/admin-seo-test.php
php tests/admin-pages-test.php
php tests/admin-page-sections-test.php
php tests/admin-homepage-builder-test.php
php tests/admin-dashboard-operations-test.php
php tests/frontend-cms-test.php
php tests/frontend-directory-test.php
php tests/form-enquiry-storage-test.php
php tests/admin-faqs-test.php
php tests/admin-translations-test.php
php tests/admin-password-reset-test.php
php tests/admin-settings-test.php
php tests/homepage-content-test.php
php tests/public-runtime-test.php
php tests/site-chrome-test.php
php tests/blog-taxonomy-test.php
python scripts/validate_project.py
```

The public runtime regression test also checks directory search/filter controls, result announcements, reduced-motion support, keyboard-accessible Super Admin module search and the shared UX asset loading. These repository tests include static regression assertions. The pricing guard scans public HTML, PHP, JavaScript and JSON source for numeric currency amounts and checks the private-payment caption on the principal public routes. They do not constitute a live MySQL integration test, browser end-to-end test, accessibility conformance audit, performance measurement, backup/restore proof, DNS verification or mail-delivery test.

## Required staging checks
- Apply all SQL migrations, including 005_member_accounts.sql, and verify PDO MySQL connectivity.
- If a legacy private members.json file exists, verify its one-time import into member_accounts, confirm the archived members.json.imported file remains private, compare account counts, and test member login/password change. Do not manually delete the source archive until a verified backup exists.
- Test unauthenticated admin access, each permission boundary, CSRF rejection, role changes, last-Super-Admin protection and session revocation.
- Submit contact, booking and membership requests using owner-approved test details; verify SQL rows, payment preference references, membership application data and email delivery separately.
- Test the one-time country import, city CRUD, parent-country availability gate, profile-location associations, public SQL directory response, JSON fallback and consent/availability filtering.
- Publish a test service and verify it appears in the booking service selector; archive it and verify it disappears.
- Upload approved test images and verify size/type checks, re-encoding, alt text, archive behavior and script-execution denial.
- Test mobile and desktop layouts, keyboard-only use, focus states, form errors, screen-reader announcements and reduced motion.
- Restore a backup into a separate staging database and verify table counts and critical relationships.

Never use real customer data, real payments or unsolicited emails for QA.\nWebsite appearance coverage includes `tests/admin-themes-test.php`: Super Admin-only permission, allowlisted public theme response, current-theme default and both theme styles. Browser QA must still check all public templates, mobile navigation, profile pages, forms and contrast under each theme.\n