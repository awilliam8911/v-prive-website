# Business identity and brand assets

## Admin workflow

1. Open `/admin/control-centre.php`, then **Business Identity**.
2. Upload the logo and optional favicon. JPEG, PNG and WebP are accepted; SVG is intentionally rejected; animated WebP input is flattened to a still image when GD supports decoding it. GIF is not accepted.
3. Enter the public trading name, optional registered legal name and accessible logo text.
4. Enter registered-office, business and correspondence addresses separately. Add branch rows as needed.
5. Keep each address private unless the owner has approved its public disclosure. Tick **Display this address publicly** only for approved addresses.
6. Save a draft, inspect the preview, then publish. Publishing, uploading and restoring require authenticator MFA.
7. Use revision history to restore a previous snapshot as a draft. A restore never publishes by itself.

## Upload controls

- Maximum request file size: 5 MiB.
- Maximum dimensions: 5000 × 3000 pixels and 12 megapixels.
- Server-side `fileinfo` MIME detection and image decoding are required.
- Images are re-encoded to WebP with generated 160-bit random filenames. Original filenames and image metadata are not exposed.
- `uploads/brand/.htaccess` denies executable extensions and directory listing. Do not delete or weaken it.
- Keep the folder writable by the PHP process and readable by Apache. The application does not require Terminal or shell access.
- Existing uploaded assets are intentionally retained because earlier revisions may reference them.

## Privacy and publication

The public `/site-structure-data.php` response contains only explicitly public addresses. Registered-office and correspondence addresses are not returned unless the administrator deliberately marks them public. Map URLs must use HTTPS and are rendered as external links with `noopener noreferrer`. The same approved address list is shown in the shared footer and on the Contact page. The Privacy Policy address line is populated from the same public address list and otherwise says it is not currently published; no sample address is embedded. The Contact page's former static Dublin map has been removed.

Migration `035_business_identity_management.sql` clears the old sample address from the live draft, published configuration and prior restorable snapshots. Do not substitute a guessed address. The owner must enter verified business details before publishing them.

## Deployment

1. Upload the release ZIP through cPanel File Manager and preserve hidden files.
2. Confirm PHP 8.4+ and enable `fileinfo`, `gd` and GD WebP support in MultiPHP Extensions.
3. Confirm `uploads/brand/` exists and is writable by PHP. Preserve its `.htaccess`.
4. Back up the database in phpMyAdmin.
5. Apply migration 035 after migrations 002–034 through `/admin/database-migrations.php` in the required numerical order. Use the browser runner's backup confirmation and exact typed confirmation. If it fails, inspect the schema before retrying; never blindly re-run a partially applied migration.
6. Sign in as a Super Admin with authenticator MFA, configure verified details, save a draft, preview and publish.
7. Verify the header logo, favicon and public address display on homepage, directory, contact, legal and Journal pages in desktop and mobile viewports.
