# Changelog

## 2026-12-09 — premium UX refinement
- Activated the existing hidden profile directory filter with live name search, language/gender/service filters, recommended and alphabetical sorting, live result counts and an accessible empty state. The enhancement works with both the static fallback and SQL-managed catalogue.
- Added a skip-to-content link, a user-controlled hero-video pause/play control, and automatic video pause for reduced-motion preferences.
- Refined public typography, focus states, catalogue cards, enquiry controls, mobile spacing and announcement presentation while preserving the Classic theme's charcoal, ivory and antique-gold identity.
- Added permission-aware Super Admin module search, result feedback, Escape-to-clear and the `/` keyboard shortcut, with responsive dashboard and form refinements.
- Added cache revalidation for the shared admin stylesheet and regression assertions for the new UX behaviors.


## 2026-12-08 — remediation branch
- Added PDO/MySQL schema, seed data, migration runner and shared-hosting documentation.
- Added Super Admin setup/login/logout, session controls, CSRF, throttling, RBAC and audit logging.
- Added responsive admin UX and live database dashboard.
- Added SQL admin modules for services, enquiries, destinations, profiles, administrator accounts/roles, public media, memberships, multilingual FAQs, audit history, system health and administrator session monitoring and versioned SEO metadata editing and structured page content CMS.
- Connected public contact/booking/comment/membership submissions to SQL enquiry and membership records; email notification is separate.
- Connected public country and booking service data to SQL with safe fallbacks.
- Replaced the booking form's hard-coded partial profile selector with the public profile directory and removed duplicate frontend controllers/script loading.
- Added regression tests and CI for PHP 8.4 and 8.5.
- Removed `well-known-sanitized.zip` from the remediation branch while retaining extracted website files.
- Updated operational, testing, deployment, privacy and audit documentation.

All work remains on `audit/remediation`; production has not been deployed.