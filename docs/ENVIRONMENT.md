# Velora Privé — Environment and Private Configuration

## Approved location

The project remains self-contained in one Velora project folder. The optional environment file belongs **inside** its existing `velora-private/` directory:

```text
velora-prive/
├── includes/
│   ├── environment.php
│   └── database.php
└── velora-private/
    ├── .htaccess
    ├── .gitignore
    ├── .env.example
    ├── .env                 # create on the server; never commit
    └── database.php         # legacy fallback; do not maintain both sources
```

Do not create a separate `velora-private` folder beside the project, and do not put secrets in the public document root.

## Installation through cPanel File Manager

1. Keep the shipped `velora-private/.htaccess` file containing `Require all denied`.
2. Set `velora-private/` permissions to **0700** where supported.
3. Copy `.env.example` to `.env` inside `velora-private/`.
4. Enter the staging or production values privately and set `.env` permissions to **0600**.
5. Verify `/velora-private/`, `/velora-private/.env`, and `/velora-private/.env.example` return 403 or 404 before adding secrets.
6. Never include the populated `.env` in GitHub, screenshots, support tickets or deployment ZIPs.

The loader refuses symbolic links, paths outside the project-local private directory, and group/world-readable environment files on POSIX hosts. Host-provided process environment variables take precedence over values in the file. The parser does not execute PHP, shell commands, variable interpolation or multiline values.

## Currently supported values

| Key | Purpose |
|---|---|
| `VELORA_APP_ENV` | Environment label (for example, `production` or `staging`). |
| `VELORA_APP_DEBUG` | Strict boolean setting for future centralized debug gating; production must remain false. |
| `VELORA_APP_URL` | Canonical application URL for configuration consumers. |
| `VELORA_DB_HOST` | MySQL/MariaDB host. |
| `VELORA_DB_PORT` | Database port, 1–65535; defaults to 3306. |
| `VELORA_DB_NAME` | Database name. |
| `VELORA_DB_USER` | Database username. |
| `VELORA_DB_PASSWORD` | Database password. |
| `VELORA_DB_CHARSET` | Character set; defaults to utf8mb4. |
| `VELORA_DB_TIMEOUT` | Connection timeout, 1–10 seconds; defaults to 5. |
| `VELORA_MAIL_RECIPIENT` | Enquiry notification recipient. |
| `VELORA_MAIL_SENDER` | Enquiry notification sender. |

When any required `VELORA_DB_*` credential is present, all four required database values must be supplied. Otherwise, the existing project-local `velora-private/database.php` remains a backwards-compatible fallback. An explicitly configured `VELORA_DB_CONFIG` absolute PHP file remains the highest-precedence hosting override and must resolve outside the document root.

## Other private configuration files

The existing backup, remote-storage, malware-scanner and crawler integrations still have dedicated project-local PHP example files. They are not silently migrated by this initial environment-loader change. Their consumers and key rotation/recovery requirements must be migrated and tested individually before removing those compatibility files. In particular, preserve a recoverable offline copy of the backup-encryption key; losing it makes encrypted backups unrecoverable.

## Secret handling

- Never commit populated secrets. The root and private `.gitignore` rules exclude `.env`, populated private PHP files and encryption keys.
- Do not print environment values in logs, admin screens or diagnostics.
- Use separate staging and production credentials.
- Rotate credentials after suspected exposure and document recovery steps.
- Do not place private media, backups or logs in publicly served directories.
