# Velora Privé — Environment and Private Configuration

## Project-local private directory
The default private configuration location is `velora-private/` inside the project directory. It is protected by its own `.htaccess` and the project root rules. Set the directory to 0700 and populated PHP files to 0600 where supported. Never commit populated secrets.

## Supported configuration
| Setting / file | Purpose |
|---|---|
| `velora-private/database.php` | PDO MySQL credentials and connection configuration (copy the structure from `config/database.example.php`). |
| `velora-private/admin-setup.php` | One-time Super Admin setup key. Delete after initial provisioning. |
| `VELORA_DB_CONFIG` | Optional absolute path override for the PDO config file. The project-local file is the default. |
| `VELORA_ADMIN_SETUP_KEY` | Optional environment override for the one-time admin setup key; takes precedence when valid. |
| `VELORA_PRIVATE_DIR` | Optional private storage path for the legacy member login-attempt limiter and private gallery. A legacy members.json file in this directory is imported once by migration 005 and renamed to members.json.imported after a successful SQL import. |
| `VELORA_SETUP_KEY` | Setup key for the legacy member account setup flow; separate from SQL Super Admin provisioning. |
| `includes/contact-config.php` | Mail recipient and sender used by public enquiry notifications and administrator password-reset messages. The sender must be a valid domain mailbox; PHP `mail()` delivery must be verified on staging. |

Do not paste secrets into chat, commit them to Git, or include them in screenshots or tickets. The SQL admin and legacy member systems have separate setup keys and account stores.