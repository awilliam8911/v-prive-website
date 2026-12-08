# Phase 01 — Live and Functional Audit

**Status:** Source-level review only; live runtime verification blocked.

## Access result
The production URL `https://www.velorapriveag.com/` and staging URL `https://staging.velorapriveag.com/` were inaccessible to the available browser inspection tool during this pass. No claim is made that either site was browsed. Browser console, network requests, rendered screenshots, responsive breakpoints, actual form responses and HTTP status codes have not been verified.

## Route inventory from repository tree
- Public homepage and supporting pages.
- Models directory and 35 individual `/model/<slug>/` routes in the current remediation tree.
- Services index and 10 service detail routes.
- Locations, booking, contact, membership, login, FAQ, blog/journal and policy/legal routes.
- 27 language landing routes.
- Admin login/setup/dashboard and permission-gated admin modules.

## Source-level issues found and addressed
- Booking profile selector contained a hard-coded list of 24 names although the public model directory contains more routes. It now derives choices from the public `/models/` page and retains a requested `?companion=` value after loading.
- `site.js` and `velora-features.js` both implemented model filtering, creating duplicate controllers/options. The older duplicate controller was removed.
- Booking page loaded `velora-features.js` twice. The duplicate include was removed.
- Booking date minimum used UTC; it now uses the visitor's local calendar date.
- Public form handler previously relied on mail delivery and did not create SQL enquiry records. It now stores contact/booking/comment/membership requests transactionally before success receipt; email notification is separate.
- Published SQL services can populate the booking service selector; static options remain as fallback.
- Country directory now reads published SQL countries with a JSON fallback.

## Not yet verified
- Navigation, footer links, breadcrumbs, all internal/external links and route status codes.
- Actual profile/service/location search/filter/sort behavior in browser.
- Mobile menu behavior and responsive rendering at desktop/tablet/mobile widths.
- Public form success, validation, CSRF, rate-limit, SQL insert/rollback and actual inbox delivery on staging.
- Booking destination context and structured country/city selection.
- Member login, private gallery, upload/path protections and account recovery.
- Browser console, failed network requests, caching, MIME types and redirects.
- Cross-browser compatibility and screen-reader/keyboard behavior.

## Required next verification
Use the HostSailor staging site with a dedicated staging database and test mailbox. Follow `docs/TESTING.md` and `docs/RELEASE-CHECKLIST.md`; use only owner-approved test records. Record screenshots, HTTP outcomes, console/network errors, and DB row results before closing Phase 01.