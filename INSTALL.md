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

## Automatic GitHub-to-HostNin deployment

The repository's GitHub Actions workflow deploys the `main` branch directly to the live HostNin document root using FTPS. It runs on every push and can also be started manually from GitHub Actions.

Required repository secrets (already configured for this project):
- `FTP_SERVER`
- `FTP_USERNAME`
- `FTP_PASSWORD`

The workflow intentionally excludes the private `config/config.php`, uploaded media, logs, runtime storage and GitHub metadata. Do not add secrets to repository files. A successful deployment confirms file synchronization and public homepage availability; it does not prove that every database-backed feature works.

## Create the private configuration file
1. In cPanel File Manager, open the repository's `config` folder.
2. Copy `config.example.php` and name the copy `config.php`.
3. Edit only `config.php` on the hosting server and replace `SET_DATABASE_PASSWORD_ON_HOSTING_ONLY` with the MySQL user's password.
4. Do not upload the password to GitHub or send it in chat. The `config/.htaccess` file denies direct web access to this folder.

## First Super Admin setup without a Setup Key

The installer no longer asks for a Setup Key. It is protected by cPanel Directory Privacy (HTTP Basic Authentication), which must be enabled before opening it. This prevents an unauthenticated visitor from claiming the first Super Admin account.

1. In cPanel, open **Directory Privacy**.
2. Select the website document root where `install.php` is deployed.
3. Enable password protection for that directory and create a temporary dedicated hosting username/password. Do not reuse the admin account password.
4. In File Manager, copy `config/config.example.php` to `config/config.php` and set only the MySQL password in the private file.
5. Open `https://madokmuktofoundation.com/install.php`. The browser should first show the hosting authentication prompt. Enter the temporary Directory Privacy credentials.
6. Complete the first Super Admin form with a name, email and unique password of at least 12 characters.
7. After success, immediately delete `install.php` and disable/remove the temporary Directory Privacy protection if it was applied to the whole website root. If possible, scope protection to a dedicated setup directory instead; do not leave the public website behind the temporary password prompt.
8. Remove the temporary Directory Privacy user after setup.

If the hosting authentication prompt does not appear, stop. Do not submit the admin form; the installer deliberately rejects requests without hosting-level authentication.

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
- Do not create the first administrator with a weak or shared password. The one-time installer requires cPanel Directory Privacy authentication and creates the first administrator.
- Back up the website and database before deployment or schema changes.
- Confirm HTTPS and a currently supported PHP version before public launch.

## Current application scope

The public site supports Bangla and English, and loads published news, activities, pages and gallery items from MySQL. The administration area includes member and volunteer registration/status management, news, activities, pages, gallery, donations, finance transactions, reports, receipts and audit logs.

The admin login URL is `https://madokmuktofoundation.com/admin/`. The first super administrator is created by the one-time installer. The live admin URL currently returns HTTP 401 from the hosting path, so the login form and protected modules must be considered unverified until the hosting access rule is identified and corrected.

## Database installation and upgrades

For a fresh installation, use the one-time installer described above; it creates the schema and first administrator. The base schema includes the gallery and login-rate-limit tables. For an existing production database, back up the database first and apply only missing migrations. Do not re-import the entire schema into a live database as a substitute for an upgrade.

The application must have a private server-side `config/config.php` with the correct database password. This file is excluded from deployments and must never be committed or sent in chat.

## Verification status

GitHub Actions checks PHP syntax, deploys the files and checks the public homepage. It also records the HTTP response from admin routes to help distinguish an application login issue from HostNin directory privacy or upstream access rules. A green deployment alone is not a full production acceptance test. Confirm the live database connection, schema, administrator login and each CRUD workflow before declaring the website production-ready.
