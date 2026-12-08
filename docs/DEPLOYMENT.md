# Velora Privé — Deployment and Rollback

## Current release state

The remediation snapshot has been merged into `main`. The merge is a source-control event, not a hosting deployment. No production deployment is authorized by this guide. GitHub Actions is not configured as an automatic HostSailor deployment for this project.

Deploy the reviewed `main` commit to the **staging** document root first. Record the exact commit SHA uploaded and compare it with the approved GitHub commit before testing.

## Staging deployment

1. Confirm the HostSailor staging document root and PHP handler in cPanel. Back up the current staging files, database and protected member data; verify restoration into a separate test location.
2. Confirm PHP 8.4 or 8.5 and required extensions: PDO, pdo_mysql, fileinfo, and GD with WebP support if public media uploads are enabled.
3. Upload the approved `main` snapshot to staging. Preserve hidden files, especially `.htaccess`, existing approved media and profile assets. Do not upload repository secrets or test data.
4. Create a separate staging MySQL/MariaDB database and least-privilege database user. Import `database/schema.sql`, then `database/seed.sql`. Apply pending migrations 002, 003, 004 and 005 in order using phpMyAdmin or the CLI-only migration runner. Migration 001 is the baseline represented by the schema import; do not blindly reapply it to an existing database.
5. Store the database configuration outside the document root and configure `VELORA_DB_CONFIG`. Store the one-time administrator setup key in a separate PHP file outside the document root, mode 0600, and configure `VELORA_ADMIN_SETUP_KEY_FILE`; use a 0700 parent directory. Never put credentials in Git, browser-visible files, screenshots or chat.
6. Verify both configured paths resolve outside the document root. Create the first Super Admin over HTTPS, then immediately remove the one-time setup-key file/environment value. Rotate any setup key previously exposed in chat, logs, screenshots or source control.
7. Confirm uploads/media is writable only as required and that uploaded files cannot execute as scripts. Verify direct requests to private storage, dotfiles, VCS directories, SQL files, config files and source-only directories are denied.
8. Verify HTTPS redirection, clean URLs, security headers, public routes, `/admin/login.php`, permissions and database-backed modules. Confirm the approved address and all five payment preference options remain unchanged; confirm there are no public rates or numeric prices.
9. Run all repository tests plus the manual acceptance procedures in `docs/TESTING.md` and `docs/RELEASE-CHECKLIST.md`. Use synthetic test accounts and mailboxes only. Do not send unsolicited messages or real payments.
10. Verify contact, booking and membership enquiries persist in SQL and that notifications arrive. Verify administrator password recovery email, member login, gallery authorization, rate limiting and all permission boundaries.
11. Import existing location/profile/content data only through a reviewed, idempotent process. Preserve stable slugs and media references. Do not fabricate profiles, ages, consent, image rights, availability, coverage, testimonials or legal identity.
12. Record commit SHA, PHP version, migration versions, test evidence, mail/DNS results and backup/restore reference. Keep staging isolated from production member records.

## Rollback

- Stop accepting staging enquiries before a rollback if the database schema has changed.
- Restore the previous files and matching database as a pair from a verified backup.
- Do not roll back PHP files alone when the database schema has advanced unless the rollback plan explicitly supports it.
- Verify public routes, forms, member login and private gallery after restoration.
- Record rollback time, commit, database migration level and reason.

## Production release gate

Production deployment is a separate, explicit owner decision. Do not release until staging tests pass, security findings are closed or formally accepted, legal/operator and profile-content facts are verified, backups and rollback are proven, and the owner approves the exact commit. This repository change does not deploy either staging or production.
