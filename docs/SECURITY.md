# Velora Privé — Security Overview

## Implemented controls

The current `main` source includes administrator password hashing, HTTPS-only setup/login requirements, CSRF protection, session ID regeneration, strict/HTTP-only/SameSite cookies, idle expiry, database-backed administrator session revocation, login throttling, server-side role/permission checks, audit events, first-login password change, last-active-Super-Admin safeguards, prepared SQL statements, output escaping and public-image re-encoding.

Administrator password recovery uses single-use random tokens stored as SHA-256 hashes, a 30-minute expiry, request throttling, CSRF checks and session revocation. Delivery still depends on HostSailor/PHP mail configuration and must be proven on staging.

HTTPS detection is centralized. The application trusts the server's direct TLS flag and honors `X-Forwarded-Proto: https` only when the immediate peer address exactly matches an owner-configured `VELORA_TRUSTED_PROXY_IPS` entry. The allowlist is blank by default; never trust forwarded headers from arbitrary visitors or configure a proxy address without confirming it with the hosting provider.

The application supports an external database configuration file and external one-time administrator setup-key file. These are deployment controls: they are not secure until the host paths, ownership, permissions and environment variables are configured and verified.

## Remaining security acceptance work

The following items are not certified complete by repository CI and remain staging/release gates:

- Full endpoint-by-endpoint authorization and IDOR testing, including direct object access, ownership checks and permission boundaries.
- Private-gallery path traversal, symlink, direct-file and session-expiry testing.
- Administrator MFA and approval/re-authentication for sensitive changes.
- Malware scanning or a documented compensating control for uploaded media.
- CSP design and deployment; HSTS and other host headers must be verified against the actual HTTPS/proxy configuration before enforcement.
- Audit-log integrity against database operators and privileged host access.
- Staging penetration testing, dependency review and historical Git secret scanning. Rotate any credential ever committed or exposed; deleting a file from the latest tree does not erase it from Git history.
- Backup confidentiality, restore testing, incident response and access revocation procedures.

Do not claim OWASP ASVS 5.0.0 or OWASP Top 10:2025 conformance from the current automated tests. Use ASVS as a verification checklist and retain evidence for every applicable control.

## Operational rules

- Never put database credentials, setup keys, member records or private media in the repository.
- Use separate staging credentials and data. Restrict the database account to the Velora database only.
- Remove the one-time setup key immediately after first Super Admin provisioning.
- Keep private gallery assets outside the public document root where possible.
- Do not publish or expose private profile data, identity evidence, consent records or member records through public endpoints.
- No payment gateway or card processing is implemented. The five payment methods are preference choices for private arrangements only.
