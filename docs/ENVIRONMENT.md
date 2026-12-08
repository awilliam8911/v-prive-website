# Velora Privé — Environment and Private Configuration

## Preferred private configuration

Store database credentials and one-time setup secrets in restricted PHP files **outside the website document root**. Use 0700 for the private directory and 0600 for populated PHP files where supported. Never commit populated secrets.

## Supported configuration

| Setting / file | Purpose |
|---|---|
| `VELORA_DB_CONFIG` | Preferred absolute path to a restricted PDO MySQL config PHP file outside the document root. Copy the structure from `config/database.example.php`; use file mode 0600. |
| `VELORA_ADMIN_SETUP_KEY_FILE` | Preferred absolute path to a restricted PHP file outside the document root returning the one-time Super Admin setup key; use file mode 0600 and delete it after provisioning. |
| `VELORA_ADMIN_SETUP_KEY` | Optional direct environment secret for one-time SQL Super Admin provisioning; takes precedence over `VELORA_ADMIN_SETUP_KEY_FILE`. |
| `velora-private/database.php` | Backwards-compatible protected project-local database configuration fallback when `VELORA_DB_CONFIG` is not set. |
| `velora-private/admin-setup.php` | Backwards-compatible protected project-local setup-key file fallback when neither Super Admin environment variable is set. |
| `VELORA_PRIVATE_DIR` | Optional absolute private storage path for the legacy member login-attempt limiter, private gallery and one-time imported-account archive. A legacy `members.json` file is imported once by migration 005 and renamed to `members.json.imported` after a successful SQL import. |
| `VELORA_SETUP_KEY` | Setup key for the separate member-area administrator setup flow; it is not the SQL Super Admin setup key. |
| `includes/contact-config.php` | Mail recipient and sender used for public enquiry notifications and administrator password-reset messages. The sender must be a valid domain mailbox; PHP `mail()` delivery must be verified on staging. |

The application rejects configured external database/setup-key file paths that resolve inside the document root. The project-local `velora-private/` files remain compatibility fallbacks and require the shipped web-access denial rules and restrictive permissions.

Do not paste secrets into chat, commit them to Git, or include them in screenshots or tickets. The SQL Super Admin and member-area administrator systems have separate setup keys and account stores.
