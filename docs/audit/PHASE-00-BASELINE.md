# Phase 00 — Repository Baseline

**Project:** Velora Privé  
**Repository:** https://github.com/awilliam8911/v-prive-website  
**Production branch:** `main`  
**Development branch:** `audit/remediation`  
**Baseline commit:** `4d50615c85c56ac36c93b924640869688c2773a1` (`Add website files`)  
**Baseline date:** 2026-12-08  
**Status:** Initial source inventory completed; live-runtime verification and local execution remain outstanding.

## 1. Scope and method

This baseline was established from the GitHub repository tree and source files on `main`. The production website URL supplied by the project brief is `https://www.velorapriveag.com/`. Direct access to that host failed from the available web and network inspection environments during this pass; therefore, no claim is made that the live site was browsed or tested.

No production files, records, credentials, DNS settings, or hosting configuration were changed. A separate branch, `audit/remediation`, was created from the baseline commit. The production branch remains unchanged by this work.

## 2. Repository inventory

GitHub's recursive tree returned **639 entries** with `truncated=false`.

| File type | Count |
|---|---:|
| HTML | 91 |
| PHP | 9 |
| JavaScript | 5 |
| CSS | 2 |
| JSON | 4 |
| WebP | 358 |
| JPEG | 44 |
| PNG | 4 |
| WOFF2 | 3 |
| WebM | 1 |
| Markdown | 1 |
| XML | 1 |
| ZIP archive | 1 |
| Other / no extension | Remaining entries |

Key areas:

- Public pages: `index.html`, `models/`, `model/`, `services/`, `service/`, `locations/`, `booking/`, `contact/`, `membership/`, `faq/`, `booking-policies/`, `privacy-policy/`, `blog/`, and language landing pages.
- PHP endpoints: `send-message.php`, `member-auth.php`, `member-setup.php`, `member-area.php`, `private-gallery.php`, `locations-admin.php`.
- Shared PHP: `includes/contact-config.php`, `includes/member-config.php`, `includes/member-lib.php`, `includes/.htaccess`.
- Frontend assets: `assets/theme/site.js`, `velora-features.js`, `locations.js`, `locations-admin.js`, `gallery.js`, `site.css`, `velora-features.css`.
- Data: `assets/data/locations.json`, `model-search.json`, `contact-channels.json`, `live-chat.json`.
- Deployment/security: root `.htaccess`, `robots.txt`, `sitemap.xml`, `README.md`.

At the baseline commit, the repository contained `well-known-sanitized.zip` (23,471,574 bytes). It was subsequently removed from both `main` and `audit/remediation`; extracted site files remain.

## 3. Architecture and runtime

The README identifies this as a static HTML site with a small PHP layer, designed for Apache/cPanel shared hosting and PHP 8.1+. It states that there is no WordPress runtime, Node.js build, database, or required build step.

Observed implementation:

- HTML pages are pre-rendered and served as static files.
- CSS and vanilla JavaScript provide layout and browser interactions.
- PHP handles public enquiries, member authentication/setup, private gallery delivery, and location administration.
- JSON files hold editable directory/profile metadata and contact/chat configuration.
- Member records and private gallery files are stored in a filesystem directory selected by `includes/member-config.php`; when unset, the code defaults to `includes/.private`.
- `includes/.htaccess` contains `Require all denied` and `Options -Indexes`, protecting that subtree on a correctly configured Apache host.
- The root `.htaccess` disables indexes, sets 404 handling, redirects explicit HTML paths, configures a small set of response headers, and sets static asset expiry.

No evidence in the inspected files supports introducing a framework, database, Node.js build system, or cloud dependency. Preserve the current architecture during remediation.

## 4. Route and feature inventory

The tree contains 91 HTML documents, including 35 individual `model/<slug>/index.html` profile pages, a model directory, 10 service detail pages plus a services index, the main locations directory, booking/contact/membership/login pages, legal/support pages, editorial pages, and numerous language landing pages.

The repository has six PHP endpoint files at the root plus three PHP files in `includes/`. Public and privileged flows must be traced end-to-end in later phases.

## 5. Data baseline

### Locations

`assets/data/locations.json` contains **237 country records**. Every record currently has status `Coming Soon`. The dataset uses five regions: Europe, Asia, Africa, Americas, and Oceania. Eight countries are marked featured. No city records or profile-location relationship records exist in this JSON structure.

The current locations UI supports country-name/code search, region tabs, pagination, and an error fallback. It does not currently render city discovery or associated profiles. The admin endpoint edits country code, region, status, and featured flag only. The current status enum is Available, Coming Soon, and Unavailable; the brief's Requires Confirmation state is not implemented.

### Profile metadata

`assets/data/model-search.json` contains 24 profile metadata entries, while the static route inventory contains 35 individual profile pages. This 11-route mismatch is an additional data-integrity issue: metadata cannot be assumed to exist for every public profile. All location, availability, and badge values in the 24 metadata records are blank. The README also describes these as blank metadata slots and cautions that existing sample profile content and claims are not verified. No profile should be labelled available or verified until the business supplies evidence.

### Contact and live chat

`assets/data/contact-channels.json` has blank WhatsApp and Telegram values. `assets/data/live-chat.json` has `enabled: false` and empty widget identifiers. The README describes tawk.to as optional and consent-gated.

## 6. Initial findings (not yet closed)

| ID | Finding | Initial severity | Evidence / status |
|---|---|---|---|
| BASE-001 | Location directory is country-only; no city or profile relationship data is present. | High | 237 country records; no city/profile relation structure; frontend renders country cards only. Confirmed in source. |
| BASE-002 | No country is marked Available; all 237 are Coming Soon. | Medium | Parsed `assets/data/locations.json`. This may be intentional until the operator verifies coverage. |
| BASE-003 | Model search metadata is entirely blank. | Medium | All 24 records have empty location, availability, and badge fields. |
| BASE-004 | Language experience is not yet established as a first-party translation system. | Medium | Repository has language landing pages and a browser-side translation feature; central translation JSON/catalogs were not found in the inventory. Full script review pending. |
| BASE-005 | Payment methods and payment messaging | Owner decision recorded | The owner explicitly instructed that every existing payment method and its current presentation must remain. No payment methods or payment messaging are to be removed. The site still documents that payment is arranged outside website checkout; retain both statements as currently published. |
| BASE-006 | Published business address | Owner decision recorded | The owner explicitly instructed that the current published address remain exactly as it is. Do not replace or remove it. |
| BASE-007 | Initial administrator setup is intentionally disabled until a real setup secret is configured. | Informational | `includes/member-config.php` contains the explicit placeholder `REPLACE-WITH-A-NEW-SECRET-KEY`; setup code checks for a configured secret. No usable setup key was found in this file. |
| BASE-008 | Security headers are incomplete at repository configuration level. | Medium | Root `.htaccess` sets nosniff, Referrer-Policy, X-Frame-Options, and Permissions-Policy; no CSP or HSTS directive is present. Hosting-level configuration remains unknown. |
| BASE-009 | A large sanitized ZIP is committed alongside extracted files. | Low | `well-known-sanitized.zip` is 23.47 MB. Confirm whether it is needed as a repository artifact. |
| BASE-010 | Live production verification could not be completed from the available environment. | Blocker | Direct website access failed; DNS/network and browser-console checks remain outstanding. |

## 7. Security observations from source review

- The public enquiry endpoint uses a session-bound CSRF token, server-side field cleaning/validation, a honeypot, and a short IP-based throttle before calling PHP `mail()`.
- Member sessions set strict-mode and HTTP-only cookies and use SameSite Strict. The Secure flag depends on the request's HTTPS detection.
- Member passwords are stored as password hashes. The login endpoint uses a per-IP attempt limiter.
- Private gallery delivery requires an authenticated member session and validates the requested filename and resolved path before streaming an image.
- The member private-storage fallback is `includes/.private`; `includes/.htaccess` denies access to that directory on Apache. A private path outside the document root is preferable where hosting permits.
- The setup key is a placeholder in the public source, so first-admin setup is disabled until a unique secret is provisioned privately.
- No production secrets were intentionally read or extracted during this source review.

These are source-level observations, not a completed penetration test or proof of hosting configuration.

## 8. Owner decisions recorded during remediation\n\n- Preserve every existing payment method, including the booking and membership form choices and the existing footer/payment presentation. No payment method is to be removed.\n- Preserve the currently published address exactly as it appears in the website. Do not substitute or delete it.\n- These decisions supersede the earlier open questions about whether those two content areas should be changed.\n\n## 9. Baseline test status

| Check | Result |
|---|---|
| GitHub recursive tree inventory | Passed; 639 entries, not truncated |
| Production branch/commit identification | Passed; `main` at `4d50615c85c56ac36c93b924640869688c2773a1` |
| Development branch creation | Passed; `audit/remediation` |
| Source-level JSON parse for locations/profile metadata | Passed for the retrieved files |
| PHP lint | Not run; no local PHP runtime or Codespace terminal access was available in this inspection |
| JavaScript syntax/test suite | Not run |
| Browser E2E / mobile checks | Not run |
| Live HTTP status / console / network checks | Blocked by host access failure from this environment |
| Lighthouse / Core Web Vitals | Not measured |
| OWASP / ASVS verification | In progress; source review only |

## 10. Immediate next steps

1. Complete source review of all PHP endpoints, the language switcher, forms, model directory, and shared footer while preserving the approved payment methods and address.
2. Establish runnable PHP/JS checks in a reproducible local or Codespaces environment.
3. Reproduce the highest-risk inconsistencies and write regression tests before changing behaviour.
4. Resolve owner-only questions: correct legal operator/address, real destinations and cities, verified profile locations/availability, actual payment/deposit process, membership benefits, and active contact channels.
5. Continue all changes on `audit/remediation`; do not deploy without explicit authorisation.

## 11. Readiness

**NOT READY.** This is an initial repository baseline, not a completed audit. Live verification, runtime tests, owner confirmations, and security verification remain outstanding.
