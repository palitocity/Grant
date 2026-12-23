# HopeBridge Grants

A lightweight nonprofit grant application and review system built with PHP 8.1+, MySQLi, Bootstrap 5, and no framework.

## Requirements

- PHP 8.1+ with MySQLi, Fileinfo, and mbstring
- MySQL 8+ or compatible MariaDB
- Apache; `mod_rewrite` is recommended but optional
- HTTPS in production

## Installation

1. Create a MySQL database/user with least-privilege access.
2. Import `database/schema.sql`, then `database/seed.sql`.
3. Set environment variables in the hosting control panel or Apache configuration:
   - `APP_URL` (for example `https://grants.example.org`)
   - `APP_KEY` (a long random secret)
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`
   - `IDENTITY_STORAGE` (recommended: an absolute directory outside `public_html`)
4. Ensure `storage/logs` and the configured identity directory are writable by PHP but not publicly browsable. Recommended permissions are `0750` for directories and `0640` for files, adjusted for the host's PHP user.
5. Point the domain/document root at this directory. If rewrite support is unavailable, `.php` URLs continue to work.

The defaults expect database `packgeqe_hopebridge_grants`, user `packgeqe_hopebridge_grants`, and matching password. Override with the `DB_HOST`/`DB_USER`/`DB_PASS`/`DB_NAME`/`DB_PORT` environment variables if your local setup differs.

## Initial administrator

The development seed creates username `Admin404` with initial password `Admin@404`. The password is stored as a PHP bcrypt hash, never as plaintext. The first successful login is restricted to the password-change page. Change it immediately. Remove these credentials from deployment notes and use a unique password.

## Secure uploads

Identity documents are validated using both MIME content and extension, limited to 5 MB, renamed with cryptographically random filenames, and streamed only through an authenticated admin endpoint. For shared hosting, configure `IDENTITY_STORAGE` outside `public_html`. The included in-tree fallback has deny rules, but outside-web-root storage remains strongly preferred.

## cPanel deployment

Upload the application, create/import the database using cPanel, configure environment variables (or server-level equivalents), enable PHP 8.1+, and confirm Fileinfo/MySQLi. Configure HTTPS and update `robots.txt`'s sitemap URL for the production domain. Do not put secrets in the repository. Confirm Apache honors `.htaccess`; otherwise add equivalent rules in the host panel.

No cron jobs are required.

## Production checklist

- Use HTTPS and a long unique `APP_KEY`.
- Use a dedicated least-privilege database user and non-default credentials.
- Move identity storage outside the web root; test direct access is denied.
- Keep `display_errors` off and protect/rotate `storage/logs`.
- Replace legal-policy placeholders with jurisdiction-specific, counsel-reviewed language.
- Replace demo statistics and configure real organization/contact/social settings.
- Test email/contact operating procedures and backups.
- Verify admin, API, storage, and identity files do not appear in the sitemap or search results.
- Test login lockout, CSRF, session expiry, malicious uploads, direct URLs, and restore procedures on staging.
- Keep PHP, MariaDB/MySQL, Apache, Bootstrap, and Font Awesome patched.

## Architecture

Shared public components live under `includes/`; configuration is under `config/`; admin pages call `requireAdmin()`; application decisions are transactional and audited; user-controlled query values use MySQLi prepared statements. Important records are retained rather than deleted through public GET actions.
