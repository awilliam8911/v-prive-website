# Phase 02 — Architecture and Code Quality Review

## Current system
The application remains a lightweight static HTML + vanilla JavaScript/CSS + PHP system. The remediation branch adds PDO MySQL/MariaDB for admin, enquiry and selected catalogue workflows without replacing the static public site or the legacy filesystem-backed member system.

## Data paths
- Public pages and most page content: static HTML.
- Public metadata and fallback data: JSON under `assets/data/`.
- Contact/booking/membership/comment requests: PHP `send-message.php` -> SQL transaction -> optional email notification.
- Admin identities, roles, sessions, audit: SQL.
- Admin modules: SQL CRUD for services, enquiries, countries, profile records, public media, membership plans/applications and admin users/roles.
- Locations endpoint: SQL published countries, then JSON fallback.
- Booking service selector: SQL published services, then static fallback options.
- Legacy members/private gallery: protected filesystem JSON and private files.

## Code quality improvements
- Added PDO bootstrap with native prepared statements.
- Added reusable admin authentication, CSRF, permission and audit helpers.
- Added transactional country import and membership plan benefit persistence.
- Added output escaping and bounded query results in admin screens.
- Added public media signature/MIME validation, bounded file size/dimensions/pixels, re-encoding and script-execution restrictions.
- Removed duplicate frontend model filter logic and duplicate booking feature script include.
- Added regression tests and PHP 8.4/8.5 CI.

## Architectural boundaries
- No React/Vue/Next/Laravel/Node build or paid service introduced.
- The SQL admin profile records are not yet the source of truth for existing public profile HTML pages.
- Service admin publishing affects the booking selector, but not all static service-detail content.
- Country records are SQL-backed after import, but city/profile-location relationships remain unpopulated.
- Translation catalogs, page content, SEO metadata, settings and legal pages remain primarily static.
- Legacy member accounts are not migrated into admin SQL identities.

## Outstanding architecture work
- Define a safe, reviewed importer for approved existing profile/service/page content without changing slugs or media references.
- Complete city and profile-location relationships using verified owner-supplied data.
- Implement public rendering for approved SQL-managed content or document the exact static export workflow.
- Implement translation catalog and language persistence architecture with reviewed translations.
- Complete endpoint-level integration tests, database backup/restore and concurrency tests.
- Verify PHP/Apache/LiteSpeed hosting behavior on staging.