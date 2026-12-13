# Velora Privé — repository overhaul plan

**Status:** active, incremental refactor  
**Baseline:** current `main` tree inspected 13 December 2026  
**Hosting constraint:** Apache/cPanel shared hosting; retain the existing PHP entry-point URLs and avoid a mandatory Node, Composer, Docker or shell deployment.

## Verified repository inventory

The inspected tree contains 875 tracked files, including 333 PHP files, 19 JavaScript files, 7 CSS files, 47 SQL files and 69 PHP files under `admin/`. It contains no tracked `.hack` or `.hh` source files. The runtime documented by the project is PHP with browser-native JavaScript, CSS and MySQL/MariaDB. A root `.gitattributes` file now explicitly tells GitHub Linguist to classify `.php`, `.js` and `.css` by their actual runtime languages.

The root-level route files and existing clean URLs are part of the cPanel deployment contract. They must not be moved or renamed in a bulk operation. Internal code can be reorganized behind those stable entry points.

## Target structure

Keep the document-root-compatible route entry points while organizing implementation by responsibility:

- `admin/`: thin authenticated administration controllers; stable URLs retained.
- `includes/`: shared bootstrap, authentication, authorization, domain services, repositories, validation, rendering and reusable page shells.
- `assets/theme/`: one token-based design system, shared components, page-level styles and browser-native JavaScript modules.
- `database/`: canonical baseline schema, ordered migrations, seed data and checksum manifest.
- `tests/`: syntax, unit/regression, schema, migration, route, accessibility and integration checks.
- `docs/`: current operator instructions, architecture, deployment and audit evidence.

Do not introduce a framework or build tool that makes staging deployment dependent on shell access. Keep private configuration, evidence, uploads and member data outside public delivery paths.

## Workstreams and order

1. **Stabilize existing work.** Repair and merge verified fixes for media selection, publication diagnostics and country/city availability. Do not merge failing or unreviewed code.
2. **Administration shell.** Establish one authenticated header, permission-filtered navigation, sign-out control, page title/actions region, breadcrumbs and responsive behavior. Migrate every authenticated admin module in controlled batches. Keep login, setup, MFA and error pages on a deliberate, matching authentication shell rather than forcing them into the signed-in layout.
3. **Public-site chrome.** Establish one canonical public header, mobile navigation, footer, language selector and active-route behavior. Migrate public routes without changing their canonical URLs or dropping page-specific content.
4. **Design system.** Consolidate typography, spacing, colors, breakpoints, buttons, forms, tables, alerts, cards, badges, menus, icons and focus states into shared CSS tokens/components. Remove obsolete overrides only after visual regression checks.
5. **JavaScript.** Define explicit module ownership, shared fetch/error handling, event lifecycle and progressive enhancement. Remove duplicate handlers and inline script fragments where safe; do not require a bundler.
6. **PHP application structure.** Keep route files as thin adapters. Move repeated business rules into domain helpers/services and database access into focused repositories. Standardize escaping, validation, exceptions, HTTP responses and logging.
7. **Database integrity.** Reconcile every numbered migration with the fresh-install bundle and checksum manifest. Test both empty installation and upgrade from supported existing schemas. Never import the fresh-install bundle over a populated database.
8. **Quality gates.** Lint every PHP file, check every JavaScript file, validate CSS, run all regression tests and MySQL installation tests. Add route coverage and automated checks for duplicate shell markup, stale asset versions, missing navigation targets and inconsistent schema definitions.
9. **Staging acceptance.** Prepare a staging-only package, preserve cPanel-generated configuration and private data, apply pending migrations only after backup, and verify public/admin routes, mobile layouts, forms, media, permissions and logs. Production remains untouched.

## Safeguards and usability

Remove duplicated confirmation prompts and unnecessary workflow friction where the same authorized action already records the decision. Keep authentication, authorization, CSRF protection, private-file access controls, adult-status verification, genuine publication consent, image-release scope, withdrawal handling, malware scanning and auditability. These are core data-integrity and safety requirements, not optional UI clutter.

## Definition of done

- Every public and admin page uses the appropriate shared shell and design tokens.
- No broken navigation links, duplicate headers, unhandled PHP warnings/fatals or inconsistent active states.
- All PHP files pass syntax checks on supported CI versions.
- All JavaScript passes syntax checks; CSS passes validation.
- All regression, database-install and migration checks pass.
- Fresh install and existing-install upgrade paths are both verified.
- Staging browser acceptance is recorded separately from CI; no deployment is described as tested until it has actually been tested.
- Production has not been changed.


## Execution status — 13 December 2026

### Completed and merged

- **Admin page shells:** all 61 admin page UIs in the 69-file admin PHP inventory now use either the shared signed-in shell or the deliberate shared authentication shell. The remaining eight PHP files are action, export, media-stream or preview-data endpoints and intentionally do not render page navigation.
- **Signed-in admin shell:** includes/admin-layout.php provides permission-filtered global navigation, active-page state, escaped contextual links and CSRF-protected POST sign-out.
- **Authentication shell:** includes/admin-auth-layout.php provides one escaped brand component for sign-in, recovery, password-change, setup and MFA flows. Auth pages remain separate from signed-in navigation.
- **Admin consistency batches:** PRs #46–#53 and #56 migrated the dashboard, profile management, content, editorial, booking, location, media, security, settings, translation, site-builder and integration screens. Existing page permissions and contextual actions were retained.
- **Public navigation:** PR #54 raised public navigation/footer link targets to 44px and corrected a legacy fallback bug where desktop navigation could remain visible while hidden from assistive technology. The fallback now synchronizes ARIA state across viewport changes and restores focus when returning to desktop.
- **Public design tokens:** PR #55 introduced canonical color, typography, spacing, radius, shadow and motion tokens for the public site. Legacy --Velora-* aliases remain for exported WordPress markup; both theme variants map to the same token contract.
- **Language classification:** .gitattributes explicitly maps PHP, JavaScript and CSS to their actual languages for GitHub Linguist.
- **Earlier functional repairs:** PRs #43–#45 corrected media selection, publication diagnostics and country/city availability synchronization.

### Verification completed

- The merged implementation batches passed the repository's PHP syntax/regression matrix on PHP 8.3, 8.4, 8.5 and 8.6.
- The MySQL 8.0 fresh-install integration workflow passed for the merged batches.
- Regression tests now cover shared admin shells, contextual action URL validation, authentication branding, private media preview endpoint behavior, public navigation accessibility and design-token compatibility.

CI success is not the same as full browser acceptance or proof of production readiness.

### Remaining work

- Page-by-page visual review of every public route at mobile, tablet, laptop and wide desktop sizes.
- Browser-based end-to-end checks for navigation, forms, menus, media, profile editing, publishing and admin workflows.
- Consolidation of duplicated JavaScript handlers and clearer module ownership.
- Further PHP domain/service/repository refactoring where dependency tracing proves it safe.
- Full migration audit, including supported populated-database upgrade paths and schema drift checks; the fresh-install workflow alone does not prove upgrades.
- Performance measurement and optimization using real route and query traces.
- Full WCAG 2.2 AA assessment across all public and admin pages, not only navigation.
- Staging-only cPanel acceptance after a verified backup and review of pending migrations. Production must remain untouched.

### Deployment status

No staging or production deployment was performed as part of these GitHub changes. The repository must not be described as fully production-ready until the remaining browser, migration-upgrade, accessibility, performance and staging checks are completed.
