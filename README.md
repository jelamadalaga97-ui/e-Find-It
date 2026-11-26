# e-FIND-IT - Teacher Report Management System

PHP/MySQL application for managing teacher reports, file attachments, retrieval logs, and teacher accounts.

## Requirements

- PHP 8.0 or later with PDO MySQL, Fileinfo, OpenSSL, Mbstring, JSON, and sessions
- MySQL 8.0-compatible MySQL/MariaDB
- Apache with the hosting provider's supported `.htaccess` features
- HTTPS for production

## InfinityFree deployment

### 1. Back up the current installation

Before changing databases or files, export the current database from phpMyAdmin with **structure and data** selected. Keep a separate copy of the existing uploads directory. Test the backup before relying on it.

`database/schema.sql` is a **schema-only, non-destructive template**. It creates missing tables and does not drop tables, add sample users, or export existing records. It is not a substitute for exporting the live database. For an existing installation, preserve its records by restoring a full phpMyAdmin export to the hosting database; review/resolve schema differences before importing.

There are no default accounts. A fresh schema import creates no users, so a working deployment needs the existing user records from the backup or a separately provisioned administrator account.

### 2. Create the hosting database

In the InfinityFree control panel, create a MySQL database and note the exact **host, database name, username, and password** it provides. Do not use `localhost` or credentials from the example file. Open that database in phpMyAdmin and:

- Restore the full export when moving an existing installation; or
- Import `database/schema.sql` only when intentionally creating a new empty database.

Before running `database/migrate_report_owners.sql`, check in phpMyAdmin whether `reports.user_id` already exists:

```sql
SELECT COUNT(*) AS has_report_owner
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'reports'
  AND COLUMN_NAME = 'user_id';
```

Only when the result is `0`, take a backup and run the migration once before deploying the updated PHP files. Do not run it after importing `database/schema.sql` or after a migration that already added `user_id`; it contains an `ALTER TABLE` and is not idempotent. The migration assigns legacy reports only when the teacher name matches exactly one active teacher account. Ambiguous or unmatched records remain visible to admins but are not exposed to teachers; an admin should resolve those records manually after checking the original records.

Do not run `setup.php` or `update_schema.php` on InfinityFree. They are CLI utilities, and shared hosting does not provide the required database-creation privileges. Neither script is a public installation page.

### 3. Configure the application

Copy `.env.example` to `.env` and set values using the control panel's actual values:

```ini
APP_ENV=production
APP_URL=https://your-assigned-domain

DB_HOST=the-hostname-from-the-control-panel
DB_NAME=the-database-name-from-the-control-panel
DB_USER=the-database-username-from-the-control-panel
DB_PASSWORD=the-database-password-from-the-control-panel
HOST_UPLOAD_LIMIT=10485760
```

Set `APP_URL` to the HTTPS origin where the app is installed, without a trailing slash. Place the application files in the domain's document root; the custom Apache error-page paths assume that location. Do not commit or include `.env` in a deployment ZIP; `.gitignore` does not filter files from manually-created ZIPs. The root `.htaccess` also denies web access to it. If the host offers a private path outside the web root, store it there and point `E_FIND_IT_ENV_FILE` to that file.

If configuring password reset mail, set the SMTP variables in the private `.env` as well. For Gmail, use an App Password (not the account password), enable SMTP on port `587` with TLS, and set `SMTP_FROM_EMAIL` to an address the SMTP account may send as. Never put credentials in frontend files.

### 4. Upload files and permissions

Upload the application into the domain's document root, including `vendor/` (PHPMailer is required). Do not upload `.env.example` as a configured secrets file or any local database backup. Keep `.htaccess` files intact. Ensure `uploads/` and `uploads/profile_pics/` are writable by PHP, but not writable by other users where the host permits stricter permissions. Confirm a PHP file placed in an upload directory cannot execute.

The application defaults to a 10 MiB upload ceiling in production, and also clamps it to PHP's active `upload_max_filesize` and `post_max_size`. The actual limit and file-retention policy depend on the hosting account's current PHP settings and provider rules; confirm both in the control panel before setting `HOST_UPLOAD_LIMIT`. The application cannot determine or guarantee the live account's limits.

### 5. Verify the deployment

Use the assigned HTTPS domain and test the checklist below with a non-production test account and a small test file before normal use. SMTP delivery, upload persistence, `.htaccess` behavior, and document access must be checked on the actual hosting account; local tests cannot prove the host's runtime behavior.

## Hosting limitations

- **Uploads:** The app enforces a 10 MiB default, or a lower PHP/server limit. Confirm the account's current upload and storage policies before increasing it.
- **Document previews:** PDF, images, and plain text can be displayed inline where the browser supports them. Office files (DOC/DOCX/XLS/XLSX/PPT/PPTX) are not browser-native preview formats. The app attempts conversion only if `exec` and a compatible LibreOffice executable are available; neither is guaranteed on InfinityFree, so do not rely on Office preview. Use a local office application when conversion is unavailable.
- **Email:** `mail()` is not a reliable delivery method on free shared hosting. SMTP is configured for TLS on port 587, but delivery depends on the provider, account, and SMTP service; verify it live. The app reports reset-email delivery failures rather than claiming success.
- **Background jobs/external services:** Do not depend on persistent workers, unrestricted outbound ports, or server executables such as LibreOffice. Shared-hosting features and limits can change; confirm them in the hosting control panel.
- **PHP/MySQL versions:** Select a PHP version supported by the control panel and compatible with the PHP 8.0+ code. InfinityFree's MySQL-compatible service can differ by account; validate the imported schema and SQL against the assigned database.

## Application workflows

- Admins manage teacher accounts, view all reports, and review retrieval logs.
- Teachers see their own dashboard data and reports, and only their own retrieval history. Teachers cannot delete reports.
- Report access and file retrieval are role-checked. Uploads are validated on the server and use generated storage names.
- Password reset codes expire and are stored as hashes. Reset messages require configured SMTP.

## Final pre-hosting checklist

- [ ] Export and verify a full database backup and a separate uploads backup.
- [ ] Obtain actual MySQL credentials from the InfinityFree control panel; do not use example values.
- [ ] Restore existing users, reports, and retrieval history from the full export; `schema.sql` alone contains no data or accounts.
- [ ] On an existing database, check for `reports.user_id`; run `database/migrate_report_owners.sql` only if it is absent. Never rerun it after the column exists.
- [ ] Set `APP_ENV`, HTTPS `APP_URL`, database values, and a private SMTP configuration in `.env`.
- [ ] Keep `.env`, SQL exports, and diagnostic files inaccessible from the web.
- [ ] Upload the full source including `vendor/`; preserve the `.htaccess` files and set upload-directory permissions.
- [ ] Confirm the selected PHP version and required extensions in the control panel.
- [ ] Confirm sign-in, session expiry, logout, and Admin/Teacher access boundaries.
- [ ] Test report create/edit/view, admin report visibility, teacher-scoped dashboard/history, and search/pagination.
- [ ] Confirm the hosting account's actual PHP and storage limits; test a small upload, inline PDF/image/text viewing, and inaccessible upload scripts.
- [ ] Test password reset and confirmation mail through SMTP; confirm failures are visible.
- [ ] Test CSS/JS/images, navigation, error pages, and responsive layout over HTTPS.
- [ ] Retain backups and check host storage/traffic constraints before using real records.

## Local development

Set `APP_ENV=local` and use local database values in a private `.env`. The configuration has local defaults for XAMPP, but production must have explicit settings. Use phpMyAdmin to import the schema or a local test database; do not use production credentials for local testing.
