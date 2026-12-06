# Installation on Hostnin cPanel

## Current application
PHP 8+ bilingual public website with a prepared MySQL/PDO connection layer and an initial database schema.

## Hostnin database details
The repository template is prefilled with the non-secret connection details supplied for this hosting account:
- Database host: sdb-76.hosting.stackcp.net
- Database name: madokmukto-353037336988
- Database user: user-7947
- Character set: utf8mb4

The database password is intentionally not stored in GitHub. Enter it only in the private server-side file `config/config.php`.

## Deploy the GitHub update
1. In Hostnin **Git Version Control**, open the `madokmukto` repository.
2. Pull the latest `main` branch.
3. Check that the new `includes/` and `database/` folders and updated `config/config.example.php` are present.
4. Deploy only after checking the deployment path and taking a hosting backup.

## Create the private configuration file
1. In cPanel File Manager, open the repository's `config` folder.
2. Copy `config.example.php` and name the copy `config.php`.
3. Edit only `config.php` on the hosting server and replace `SET_DATABASE_PASSWORD_ON_HOSTING_ONLY` with the MySQL user's password.
4. Do not upload the password to GitHub or send it in chat. The `config/.htaccess` file denies direct web access to this folder.

## Automatic database installer (recommended)
1. Copy `config/config.example.php` to `config/config.php` as described above.
2. In the private server-side `config/config.php`, replace the database password placeholder with the real MySQL password.
3. Replace `REPLACE_WITH_A_LONG_RANDOM_SETUP_KEY` with a unique random secret of at least 32 characters. Keep it private; do not put it in GitHub or send it in chat.
4. Open `https://madokmuktofoundation.com/install.php` over HTTPS.
5. Enter the setup key, first administrator name, email and a unique password of at least 12 characters. Submit once.
6. When the success message appears, immediately delete `install.php` from the hosting File Manager. Also remove the `setup_key` line from the private `config/config.php` after setup.
7. The installer creates the schema and the first `super_admin`. It refuses to run again if an administrator already exists and writes a private installation lock file.

## Manual phpMyAdmin import (alternative)
1. Open phpMyAdmin and select database `madokmukto-353037336988`.
2. Choose **Import**.
3. Select `database/schema.sql` from your computer and run the import.
4. Confirm that the initial tables appear. Do not run this against a database containing important existing data without taking a backup first.

## Connection layer
Application code can obtain the PDO connection with:

```php
$pdo = require __DIR__ . '/db.php'; // from a PHP file inside includes/
```

The connection uses PDO exceptions, associative fetches and native prepared statements. The server must have the PHP PDO MySQL extension enabled.

## Important security notes
- Never commit `config/config.php`, database passwords, API keys, or private exports.
- Keep membership, volunteer and finance data restricted to authorized administrators.
- Do not create the first administrator with a weak or shared password. The admin account creation flow will be added in a later phase.
- Back up the website and database before deployment or schema changes.
- Confirm HTTPS and a currently supported PHP version before public launch.

## Current scope and next phase
The one-time installer creates the database tables and first administrator account. It does not yet provide the administrator login, admin dashboard, public forms, or CMS screens. Those will be implemented in the next phase. The installer does not verify the live hosting connection until it is run on the Hostnin server.
