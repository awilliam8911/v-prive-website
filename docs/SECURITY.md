# Velora Privé — Security Overview

The current implementation and open security work are tracked in [the security audit](security/SECURITY-AUDIT.md) and [remediation tracker](audit/REMEDIATION-TRACKER.md).

Implemented on the remediation branch: secure admin password hashing, HTTPS-only setup/login, CSRF tokens, session regeneration, strict/HTTP-only/SameSite cookies, idle expiry, database session revocation, login throttling, server-side RBAC, audit events, first-login password change, last-active-Super-Admin safeguards, prepared SQL statements, output escaping and public image re-encoding.

Email-based administrator password recovery is implemented on the remediation branch using migration 004, hashed single-use tokens, a 30-minute expiry, throttling, CSRF checks and session revocation; actual mail delivery remains a staging verification. Not yet complete: MFA, sensitive-change approval, private admin media, complete endpoint-level authorization/IDOR tests, malware scanning, full CSP/HSTS deployment review, audit tamper resistance against database operators, and staging penetration/integration verification.

Do not interpret this overview as an OWASP Top 10:2025 or ASVS 5.0.0 conformance certificate. Full verification must be performed on staging.