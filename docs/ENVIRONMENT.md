# Velora Privé — Environment and Private Configuration

## Project-local private directory
The default private configuration location is `velora-private/` inside the project directory. It is protected by its own `.htaccess` and the project root rules. Set the directory to 0700 and populated PHP files to 0600 where supported. Never commit populated secrets.

## Supported configuration
| Setting / file | Purpose |
|---|---|
| `VELORA_DB_CONFIG` | Preferred absolute path to a restricted PDO MySQL config PHP file outside the document root (copy the structure from `config/database.example.php`; set file mode 0600). |
| `VELORA_ADMIN_SETUP_KEY_FILE` | Preferred absolute path to a restricted PHP file outside the document root returning the one-time Super Admin setup key; delete after initial provisioning. |
| `velora-private/database.php` | Backwards-compatible protected project-local PDO config fallback when `VELORA_DB_CONFIG` is not set. |
| `VELORA_ADMIN_SETUP_KEY` | Optional environment override for the one-time admin setup key; takes precedence when valid. |
| `VELORA_PRIVATE_DIR` | Optional absolute private storage path for the legacy member login-attempt limiter, private gallery and one-time imported-account archive. A legacy members.json file is imported once by migration 005 and renamed to members.json.imported after a successful SQL import. |
| `VELORA_ADMIN_SETUP_KEY` | Optional direct environment secret for one-time SQL Super Admin provisioning; takes precedence over `VELORA_ADMIN_SETUP_KEY_FILE`. |\n| `VELORA_SETUP_KEY` | Setup key for the legacy member account setup flow; separate from SQL Super Admin provisioning. |
| `includes/contact-config.php` | Mail recipient and sender used by public enquiry notifications and administrator password-reset messages. The sender must be a valid domain mailbox; PHP `mail()` delivery must be verified on staging. |

Do not paste secrets into chat, commit them to Git, or include them in screenshots or tickets. The SQL admin and member-area systems have separate setup keys and account stores. Prefer external configuration files outside the document root; the project-local `velora-private/` paths remain compatibility fallbacks.