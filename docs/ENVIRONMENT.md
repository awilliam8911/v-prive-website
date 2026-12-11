# Velora Privé — Environment and Private Configuration

## One project folder, one private configuration location

The application and its configuration remain inside the single Velora project folder. The environment file belongs inside the existing `velora-private/` directory:

```text
velora-prive/
├── includes/
│   ├── environment.php
│   ├── private-config.php
│   └── database.php
└── velora-private/
    ├── .htaccess
    ├── .gitignore
    ├── .env.example
    ├── .env                 # create privately on the server; never commit
    └── *.example.php        # safe legacy compatibility templates
```

Do not create a separate application or `velora-private` folder beside the project. Actual private media and backup data directories must remain outside the public document root; this is a security boundary for data, not a second application folder. Their paths are configured centrally in the project-local `.env`.

## cPanel File Manager setup

1. Keep `velora-private/.htaccess` containing `Require all denied`.
2. Set `velora-private/` permissions to **0700** where supported.
3. Copy `velora-private/.env.example` to `velora-private/.env`.
4. Enter the staging or production values privately. Set `.env` to **0600**.
5. Verify `/velora-private/`, `/velora-private/.env` and `/velora-private/.env.example` return **403 or 404** before entering real secrets.
6. Create the private media and backup directories at absolute paths outside `public_html`, owned by the cPanel account, with **0700** permissions. Do not place private uploads or backups in public folders.
7. Never upload, commit, email or screenshot a populated `.env`. Deployment archives contain only `.env.example`.

When `VELORA_APP_ENV` is `staging`, `development` or `test`, the dynamic `/robots.txt` policy returns `Disallow: /` and an `X-Robots-Tag: noindex, nofollow` header. Only `production` serves the production robots policy. The sitemap endpoint uses `VELORA_APP_URL` as its canonical origin.

The loader is a small non-executing PHP parser suitable for shared hosting. It rejects malformed or duplicate keys, null bytes, symlinks and unsafe file permissions; it does not evaluate PHP, shell commands, variable interpolation or multiline values. Host-provided process environment values take precedence over `.env`.

## Supported environment variables

| Group | Keys | Purpose |
|---|---|---|
| Application | `VELORA_APP_ENV`, `VELORA_APP_DEBUG`, `VELORA_APP_URL` | Environment label, strict debug flag and canonical application URL. |
| Database | `VELORA_DB_HOST`, `VELORA_DB_PORT`, `VELORA_DB_NAME`, `VELORA_DB_USER`, `VELORA_DB_PASSWORD`, `VELORA_DB_CHARSET`, `VELORA_DB_TIMEOUT` | Shared MySQL/MariaDB connection settings. If any required credential is present, all four required values must be supplied. |
| Enquiry mail | `VELORA_MAIL_RECIPIENT`, `VELORA_MAIL_SENDER` | Current PHP-mail enquiry delivery addresses. The application does not claim to use authenticated SMTP. |
| Private storage | `VELORA_PRIVATE_MEDIA_PATH`, `VELORA_BACKUP_PATH`, `VELORA_MAX_UPLOAD_BYTES` | Private media and encrypted backup storage paths and upload limit. Paths must be absolute and outside the document root. |
| Remote backup | `VELORA_BACKUP_REMOTE_ENABLED`, `VELORA_BACKUP_REMOTE_ENDPOINT`, `VELORA_BACKUP_REMOTE_REGION`, `VELORA_BACKUP_REMOTE_BUCKET`, `VELORA_BACKUP_REMOTE_ACCESS_KEY_ID`, `VELORA_BACKUP_REMOTE_SECRET_ACCESS_KEY`, `VELORA_BACKUP_REMOTE_SESSION_TOKEN`, `VELORA_BACKUP_REMOTE_PREFIX`, `VELORA_BACKUP_REMOTE_SERVER_SIDE_ENCRYPTION` | Optional S3-compatible encrypted off-site backup replication. Disabled by default. |
| Backup encryption | `VELORA_BACKUP_ENCRYPTION_KEY_BASE64` | Optional base64-encoded libsodium secretstream key. If blank, the existing protected generated key file is used. |
| CSP report privacy | `VELORA_CSP_HASH_KEY` | Optional high-entropy secret for HMAC-hashing report client identifiers; set a unique random value in `velora-private/.env`, never reuse passwords or encryption keys. |
| Administrator MFA | `VELORA_MFA_KEY_BASE64` | Optional base64-encoded 32-byte key for encrypting TOTP seeds. When migrating an existing key file, use the exact existing bytes; changing the key strands current MFA seeds. |
| Malware scanning | `VELORA_MALWARE_SCAN_ENABLED`, `VELORA_CLAMAV_TRANSPORT`, `VELORA_CLAMAV_SOCKET_PATH`, `VELORA_CLAMAV_HOST`, `VELORA_CLAMAV_PORT`, `VELORA_CLAMAV_TIMEOUT_SECONDS`, `VELORA_CLAMAV_MAX_FILE_BYTES` | Optional local ClamAV daemon settings. Disabled by default; enable only after the host confirms a local service/socket. TCP is restricted to loopback. |
| SEO crawler | `VELORA_SEO_CRAWLER_ENABLED`, `VELORA_SEO_CRAWLER_BASE_URL`, `VELORA_SEO_CRAWLER_SITEMAP_PATH`, `VELORA_SEO_CRAWLER_MAX_PAGES`, `VELORA_SEO_CRAWLER_TIMEOUT_SECONDS`, `VELORA_SEO_CRAWLER_MAX_RESPONSE_BYTES` | Optional internal SEO diagnostics crawler. Disabled by default and restricted to a public HTTPS origin. |
| Initial Super Admin | `VELORA_ADMIN_SETUP_KEY` | One-time 32+ character setup secret. Remove it immediately after the first Super Admin is created. |
| Member portal | `VELORA_SETUP_KEY`, `VELORA_PRIVATE_DIR` | One-time first-member-admin setup key and private member JSON store path. Blank path preserves an existing `includes/.private/` store if present; otherwise it uses protected `velora-private/member-data/`. Explicit paths must be absolute and private. Member data is included in encrypted file backups. |

Integer values are range-checked. Boolean values accept only `1/0`, `true/false`, `yes/no` or `on/off`. Invalid settings fail closed.

The optional remote-backup, ClamAV and SEO-crawler `*_ENABLED` values are intentionally blank in the template. Blank means use the existing protected PHP fallback if present, otherwise remain disabled. Set a flag explicitly to `false` to disable that legacy integration, or to `true` and supply its complete environment settings to move it into `.env`. Private storage paths are also blank until you choose absolute paths; when both media and backup paths are supplied, `.env` becomes authoritative for storage. This avoids accidentally overriding a working legacy configuration with template placeholders.

## Compatibility and migration

Existing member account JSON in `includes/.private/` is not moved or discarded by this release. If that directory exists, the member runtime continues using it until an operator explicitly configures `VELORA_PRIVATE_DIR` to a new protected location and migrates the data. The directory is denied by the root Apache rules and ignored by Git. New installations use `velora-private/member-data/`.

New installations should use the project-local `.env` as the single configuration source. Existing private PHP files such as `database.php`, `private-storage.php`, `backup-remote.php`, `malware-scan.php`, `seo-crawler.php` and `admin-setup.php` remain supported as backwards-compatible fallbacks during migration. The safe `*.example.php` templates remain in source control. Do not maintain conflicting values in both sources; after verifying the `.env` values on staging, remove obsolete populated PHP config files from the server.

An explicitly configured `VELORA_DB_CONFIG`, `VELORA_ADMIN_SETUP_KEY_FILE` or `VELORA_MFA_KEY_FILE` absolute path remains a legacy hosting-operator override; new deployments should keep application configuration inside the project-local private folder.

## Encryption and recovery

- Remote backup replication remains disabled until a real provider bucket and least-privilege credentials are configured.
- Backups are encrypted locally before remote upload. Remote server-side encryption is an additional layer, not a substitute.
- If using `VELORA_BACKUP_ENCRYPTION_KEY_BASE64`, preserve an offline, recoverable copy of the exact key. Losing it makes encrypted backups unrecoverable.
- If using the generated `velora-private/backup-encryption.key` file, preserve a protected offline copy and keep it out of GitHub and deployment ZIPs.
- If moving an existing `velora-private/admin-mfa.key` into `.env`, base64-encode the exact existing 32 bytes. Do not replace it with a newly generated key while administrators have active TOTP enrollment; the previous key is required to decrypt their stored seeds.
- If retaining the generated `velora-private/admin-mfa.key` file, preserve a protected offline copy and keep it out of GitHub and deployment ZIPs.
- Rotate credentials after suspected exposure and verify that old backups remain decryptable before retiring old keys.
- Never print environment values in logs, admin screens, diagnostics or browser output.
- Use separate staging and production credentials; keep production debug disabled.
