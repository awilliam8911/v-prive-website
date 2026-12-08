# Velora Privé — Deployment and Rollback

## Deployment policy
Deploy the remediation branch to staging only. Do not merge to `main` or deploy production without the owner's separate approval.

## Staging deployment
1. Back up the current staging files, database and protected member data. Verify the backup can be restored to a separate test location.
2. Confirm PHP 8.4 or 8.5, PDO MySQL, fileinfo and GD/WebP support in cPanel MultiPHP Manager and PHP extensions.
3. Upload the approved remediation branch files to the staging document root, preserving hidden `.htaccess` files and existing public media/profile assets.
4. Create or select the staging database. Import `database/schema.sql`, then `database/seed.sql`. Apply all pending numbered migrations, including `002_membership_requested_plan.sql`.
5. Prefer restricted PHP config files outside the document root: set `VELORA_DB_CONFIG` to the absolute database config path and `VELORA_ADMIN_SETUP_KEY_FILE` to the absolute one-time setup-key file path (or set `VELORA_ADMIN_SETUP_KEY` directly in the hosting environment). Use 0600 file permissions and verify both resolved paths are outside the document root. The project-local protected files remain compatibility fallbacks. Delete the one-time setup-key file immediately after Super Admin provisioning.
6. Confirm `uploads/media/` is writable by PHP and its `.htaccess` blocks script execution.
7. Verify HTTPS, clean URLs, `/admin/login.php`, the dashboard, database counts and each permission-gated admin module.
8. Run the staging checks in `docs/TESTING.md` and the checklist in `docs/RELEASE-CHECKLIST.md`.
9. Record the exact deployed commit, migration versions, test results and backup reference.

## Rollback
- Stop accepting staging enquiries before a rollback if the database schema has changed.
- Restore the previous staging files and database from the verified backup as a matched pair.
- Do not roll back only the PHP files while leaving an incompatible schema unless the rollback plan explicitly supports it.
- Verify public routes, forms, member login and private gallery after restore.
- Record the rollback time, commit and reason.

## Production release
Production release is a separate decision. Before it is considered, staging must pass the full acceptance checks, the business owner must verify profile/location/legal/payment content, and the owner must explicitly authorize merge and deployment.