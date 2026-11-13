# Blog setup

The public blog is available at `/blog`, and the protected admin dashboard is at `/blog/admin`. Blog posts, drafts, and scheduled publication times are stored in MySQL/MariaDB.

## Database and credentials

1. Import [schema.sql](./schema.sql) into MySQL/MariaDB. The default database name is `markidentitiez`.
2. Copy `blog/config.local.php.example` to `blog/config.local.php` and set `admin_password_hash` to the hash generated from your unique password. On Windows, run `Copy-Item blog\config.local.php.example blog\config.local.php` from the project directory, generate the hash with the PowerShell steps below, then paste it into the copied file. This local file is excluded from Git and blocked from direct web access.
3. You can also set `BLOG_ADMIN_PASSWORD_HASH` to the generated hash in Apache's environment. The older `BLOG_ADMIN_PASSWORD` plain-text setting remains supported for compatibility; the hash setting takes precedence when both are configured.
4. Configure the database settings in that file, or set these environment variables for Apache/PHP:
   - `BLOG_DB_HOST` (default `127.0.0.1`)
   - `BLOG_DB_PORT` (default `3306`)
   - `BLOG_DB_NAME` (default `markidentitiez`)
   - `BLOG_DB_USER` (default `root`)
   - `BLOG_DB_PASSWORD` (default empty)
   - `BLOG_TIMEZONE` (default `Asia/Kolkata`)
5. Keep credentials out of source control. The local config is ignored by Git and blocked from direct web access.

### Generate a password hash in PowerShell

Run this in PowerShell from the project directory. Enter your chosen password when prompted; it is not included in the command text:

```powershell
$securePassword = Read-Host "Enter the new blog admin password" -AsSecureString
$passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
try {
    $env:BLOG_HASH_INPUT = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
    php -r "echo password_hash(getenv('BLOG_HASH_INPUT'), PASSWORD_DEFAULT), PHP_EOL;"
} finally {
    Remove-Item Env:BLOG_HASH_INPUT -ErrorAction SilentlyContinue
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
    $securePassword.Dispose()
}
```

Copy the printed hash (it starts with `$2y$` or `$argon2`) into the `'admin_password_hash'` value in `blog/config.local.php`, for example:

```php
'admin_password_hash' => 'paste-the-generated-hash-here',
```

Save the file and reload `/blog/admin`. Sign in with the original password, not the hash. Do not put the original password in the config file.

The application creates the `blog_posts` table if it does not exist. The MySQL user must have permission to create that table, or the schema must be imported by a database administrator first.

## Scheduling and publish timestamps

The `blog_posts` table stores:

- `publish_at`: the requested publication time in UTC while a post is scheduled.
- `published_at`: the actual time a post was published, in UTC.

On the next request to `/blog` or `/blog/admin`, PHP publishes every due scheduled row by setting `published_at` to the current database UTC time, clearing `publish_at`, and changing the status to `published`. The public blog only lists published rows. No Windows Task Scheduler, cron job, or other external scheduler is used.

Because this is request-triggered PHP scheduling, a due post becomes public on the first blog/admin request at or after its scheduled time. If the site receives no request at that time, publication waits until the next request. Exact-time publishing while the site is idle requires a continuously running worker or an external scheduler.

In the admin dashboard, leave the publish time blank to publish immediately, select a future date and time to schedule, or choose **Save as draft** to keep a post private. Dates are entered and shown in `BLOG_TIMEZONE`. Existing `scheduled_at` values are migrated to `publish_at` automatically when the application connects to the database; after migration, the old column is removed.
