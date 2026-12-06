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

## Automatic GitHub-to-Hostnin pull

The repository path is also the live document root for `madokmuktofoundation.com`. Therefore, a successful cPanel Git pull updates the live files directly; a second copy/deploy step is not required. The old `.cpanel.yml` target pointed to an unrelated preview directory and has been replaced with a harmless no-op task.

A GitHub Actions workflow is included at `.github/workflows/hostnin-auto-pull.yml`. It runs after each push to `main` (and can also be started manually from the Actions tab). It calls cPanel UAPI's `VersionControl::update` function to pull `main`, checks the returned commit, and then checks that the public homepage responds.

### One-time GitHub Actions configuration

1. In cPanel, open **Security → Manage API Tokens** and create a dedicated token for GitHub deployment. Treat this token like a password. Do not put it in repository files, issues, or chat.
2. Find the actual cPanel server hostname used for your cPanel login. Use the server hostname only, without `https://`, a path, or a port. The Hostnin customer portal URL is not necessarily the cPanel API hostname.
3. In GitHub, open **Settings → Secrets and variables → Actions → New repository secret**. Add these four secrets:

| Secret name | Value |
|---|---|
| `CPANEL_HOST` | Actual cPanel server hostname |
| `CPANEL_USERNAME` | cPanel account username (not the MySQL username) |
| `CPANEL_API_TOKEN` | Dedicated cPanel API token |
| `CPANEL_REPO_PATH` | `/home/sites/14a/3/3f2bbf175b/madokmukto` |

4. Open the repository's **Actions** tab and enable workflows if GitHub asks.
5. Push a new commit to `main`, or manually run **Hostnin cPanel auto-pull** from Actions → workflow → Run workflow.
6. Check the workflow run. A green run means cPanel reported a successful pull and the public homepage returned HTTP success. If it fails, inspect the action log; secret values are not printed.

The workflow uses HTTPS on cPanel port 2083 and does not store the API token in the repository. If Hostnin blocks external cPanel API requests or the token lacks permission, ask Hostnin support to confirm that cPanel UAPI access is enabled for the account.

### Database installer is intentionally separate

The automatic pull workflow does **not** run `install.php`. The first database installation requires a private setup key and the first administrator's name, email, and password, so it must be completed once by an authorized site owner through the HTTPS installer page. Never run the installer on every GitHub push. After successful setup, delete `install.php` and remove the setup key from the private config file.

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
- Do not create the first administrator with a weak or shared password. The one-time installer creates the first administrator.
- Back up the website and database before deployment or schema changes.
- Confirm HTTPS and a currently supported PHP version before public launch.

## Current scope and next phase
The one-time installer creates the database tables and first administrator account. A starter administrator login and read-only dashboard are now available at `https://madokmuktofoundation.com/admin/` after successful installation. Sign in with the administrator email and password created during installation. The dashboard currently shows record counts and a finance summary; member, volunteer, news, activity and finance editing screens are still planned for later phases. The installer does not verify the live hosting connection until it is run on the Hostnin server.


## Admin modules added

After the initial installer has created the database tables and the first administrator, sign in at `/admin/`.

- Pages and bilingual content: `/admin/pages.php`
- Image gallery: `/admin/gallery.php`
- Donations and transactions: `/admin/finance.php`
- Date-filtered finance reports: `/admin/finance-report.php`
- Printable donation receipt: open the receipt link beside a donation in the finance page.

### Media gallery database migration

The gallery requires one additional table. In phpMyAdmin, select the same application database and import:

`database/migrations/002_media_gallery.sql`

The gallery creates `uploads/gallery/` on first use. Confirm the hosting account allows PHP to create/write this directory. Only JPG, PNG and WebP files up to 5 MB are accepted. Upload permissions and server-side MIME checks are enforced.

### Deployment and verification notes

These modules are committed to GitHub but are not considered live until the current `main` branch is deployed to HostNin, the migration is imported, and the pages are tested on the live domain. Do not overwrite the private `config/config.php` file during deployment. Never commit database passwords or setup keys.
