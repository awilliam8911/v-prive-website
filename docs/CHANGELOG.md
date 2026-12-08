# Changelog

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