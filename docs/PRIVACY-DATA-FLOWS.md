# Velora Privé — Privacy and Data Flows

## Public enquiries
Contact, booking, comment and membership forms validate inputs server-side, require CSRF protection and applicable privacy consent, and use a short hashed-IP submission throttle. Requests are stored in the SQL `enquiries` table before successful receipt is reported. Membership submissions also create a row in `memberships`. Email notification is attempted separately through PHP `mail()`; mail failure does not erase a successfully stored enquiry.

Booking records may contain name, email, optional phone, selected profile/service references where available, preferred date/time, duration, payment preference and visitor-supplied location/message details. The booking form can store structured country/city IDs when the visitor selects published records; free-text location details remain available. Do not collect card numbers, CVVs, passwords, wallet keys or identity documents through these forms.

## Administration
Admin authentication uses hashed passwords, database-backed sessions, session expiry/revocation, login throttling, CSRF protection and role/permission checks. Admin activity is recorded in `audit_logs`. Login attempts store a hash of the email/IP identity; admin sessions store IP hashes and bounded user-agent values. Audit logs may store an administrator source IP where configured. The audit UI does not display raw IP addresses.

## Profiles and media
Existing public profile pages and images remain static public website assets. SQL profile records require adult-status and written-consent confirmation before publication in the admin workflow; location associations are exposed publicly only for consented published profiles with verified Available country/city coverage, but the public static profile pages have not yet been switched to SQL. Admin media uploads are public JPEG/PNG/WebP only and are re-encoded to remove embedded metadata. Private gallery upload/delivery is not part of the new media module; the legacy member gallery remains separate.

## Membership and payments
Membership applications store applicant name/email, requested plan key and payment preference. Payment methods are preference labels only. There is no integrated checkout or payment processing; approval is not payment confirmation or activation.

## Third-party services and legal review
The optional tawk.to widget is disabled until configured and loads only after visitor action. The language selector currently uses an external Google Translate proxy rather than a complete first-party reviewed translation catalog. The actual legal operator, jurisdiction, retention schedule, email provider, translation proxy and any enabled chat provider must be verified and described accurately in the published privacy notice. Professional legal review is required for jurisdiction-specific statements.

## Automated retention policies

Migration 034 adds owner-configurable retention policies for anonymous analytics events, hashed administrator login-attempt records, completed/dead webhook delivery payloads, and processed scheduling jobs. Policies are disabled by default and can be configured at /admin/retention.php. The CLI worker scripts/cleanup-retention.php accepts only a fixed table/column allowlist, validates a 1–3650 day window, and deletes in batches of at most 1,000 rows (100 batches per dataset per run). Privacy requests, audit logs, security events, safeguarding evidence, member records, enquiries, bookings and backup manifests are explicitly excluded. The business owner must choose periods consistent with applicable law, contractual duties and operational needs before enabling any policy.
