# AYZORA Backup and Restore Guide

This guide explains how to back up the AYZORA MySQL database, how to restore a dump into a separate database for verification, and how to perform a controlled production restore.

It is written for operators. It contains no credentials, customer records, or private paths. **No restore was performed against the live database while preparing this document.**

---

## 1. What to back up

| Item | Why it matters |
|---|---|
| **MySQL database** | Contains customers, orders, products, categories, stock movements, audit logs, roles, and permissions. |
| **`.env`** | Contains `APP_KEY` and database/mail credentials. Store it encrypted and separately from the dump. |
| **User-uploaded files** | The current application stores product image URLs, so there may be no uploads. If `storage/app` contains files in your deployment, back it up too. |
| **Application code** | Versioned in Git. A database dump is not a code backup. |

> **A dump without the matching `APP_KEY` may not be fully usable.** Laravel uses `APP_KEY` for encryption and session payloads. Keep the production `.env` (or at least `APP_KEY`) with the backup set, protected as a secret.

---

## 2. Safety rules

- Treat every dump as sensitive. It contains customer names, emails, phone numbers, delivery addresses, order history, and password hashes.
- Never commit dumps, `.env` files, credentials, or customer data to Git.
- Encrypt backups at rest and in transit. Restrict access to the backup directory and the machines that can read it.
- Do not restore over a live database until you have a fresh, verified backup of the current state.
- **Always restore into a separate database first** and verify it before considering production.
- Use a dedicated MySQL user with the minimum privileges needed for backup/restore. Do not use `root` for routine operations.
- Do not run `migrate:fresh`, `db:seed`, `db:wipe`, or `migrate:reset` on a production database or on a restored copy you intend to keep.
- Double-check the database name before any `DROP DATABASE`, `TRUNCATE`, or restore command.
- Follow your organization's retention and privacy policy for customer data. Delete expired backups securely.

---

## 3. Prerequisites

- The `mysqldump` and `mysql` client binaries that match your MySQL server. Use the versions shipped with Laragon, MySQL Installer, or the server package.
- Database credentials with read access for backup and sufficient privileges for restore.
- Enough free disk space for the dump, plus room for compression and temporary files.
- For production, an approved maintenance window and a second person to verify the restore.

Set these environment variables in your shell or automation instead of hard-coding values:

| Variable | Meaning |
|---|---|
| `DB_HOST` | Database host, for example `127.0.0.1` |
| `DB_PORT` | Database port, usually `3306` |
| `DB_NAME` | Database name, for example `ayzora` |
| `DB_USER` | Backup/restore user |
| `BACKUP_DIR` | Directory for dump files |
| `MYSQL_DEFAULTS_FILE` | Optional protected client config file for automated jobs |

The Unix examples use shell variables (`$BACKUP_DIR`, `$DB_NAME`, and so on). The PowerShell examples use environment variables (`$env:BACKUP_DIR`, `${env:DB_NAME}`) or variables created inside the snippet. Set the values before running the commands.

For automated jobs, prefer a protected MySQL client option file over putting a password on the command line. Example `~/.my.cnf.ayzora` (Unix permissions `600`):

```ini
[client]
user=<db_user>
password=<db_password>
host=<db_host>
port=3306
```

On Windows, protect the file with NTFS permissions limited to the service account. Never commit this file.

---

## 4. Create a backup

### 4.1 Interactive dump (prompts for the password)

**Unix shell:**

```bash
mysqldump \
  --host="$DB_HOST" \
  --port="${DB_PORT:-3306}" \
  --user="$DB_USER" \
  --password \
  --single-transaction \
  --routines \
  --triggers \
  --events \
  --default-character-set=utf8mb4 \
  --result-file="$BACKUP_DIR/$DB_NAME-$(date +%Y%m%d-%H%M%S).sql" \
  "$DB_NAME"
```

**Windows PowerShell:**

```powershell
$dump = Join-Path $env:BACKUP_DIR "$($env:DB_NAME)-backup.sql"
mysqldump --host=$env:DB_HOST --port=3306 --user=$env:DB_USER --password --single-transaction --routines --triggers --events --default-character-set=utf8mb4 --result-file=$dump $env:DB_NAME
```

**Windows Command Prompt:**

```bat
mysqldump --host=%DB_HOST% --port=3306 --user=%DB_USER% --password --single-transaction --routines --triggers --events --default-character-set=utf8mb4 --result-file=%BACKUP_DIR%\%DB_NAME%-backup.sql %DB_NAME%
```

Notes:

- `--single-transaction` gives a consistent snapshot for InnoDB tables without locking the whole database.
- `--result-file` avoids shell redirection encoding problems on Windows.
- If the MySQL user lacks the `PROCESS` privilege on MySQL 8.0.21+, add `--no-tablespaces`.
- If the server uses GTID-based replication and the dump reports a GTID error, add `--set-gtid-purged=OFF` (MySQL only).
- MariaDB and older MySQL versions may not support every flag; remove unsupported options rather than guessing.

### 4.2 Automated dump with a protected defaults file

```bash
mysqldump \
  --defaults-extra-file="$MYSQL_DEFAULTS_FILE" \
  --single-transaction \
  --routines \
  --triggers \
  --events \
  --default-character-set=utf8mb4 \
  --result-file="$BACKUP_DIR/$DB_NAME-$(date +%Y%m%d-%H%M%S).sql" \
  "$DB_NAME"
```

### 4.3 Compress and encrypt

The examples use `<timestamp>` as a placeholder for the timestamp in the dump filename created above.

**Unix:**

```bash
gzip "$BACKUP_DIR/$DB_NAME-<timestamp>.sql"
```

**Windows PowerShell:**

```powershell
$dump = Join-Path $env:BACKUP_DIR "$($env:DB_NAME)-<timestamp>.sql"
Compress-Archive -Path $dump -DestinationPath "$dump.zip"
```

For large dumps, use 7-Zip or another tool rather than `Compress-Archive`, which has practical size limits. Encrypt the archive with your approved tool (for example `age`, `gpg`, or 7-Zip AES-256) before moving it off-site.

### 4.4 Verify the dump before trusting it

Check the file size, the completion marker, and the number of tables.

**Unix:**

```bash
ls -lh "$BACKUP_DIR/$DB_NAME-<timestamp>.sql"
tail -n 5 "$BACKUP_DIR/$DB_NAME-<timestamp>.sql"
grep -c '^CREATE TABLE' "$BACKUP_DIR/$DB_NAME-<timestamp>.sql"
```

**Windows PowerShell:**

```powershell
$dump = Join-Path $env:BACKUP_DIR "$($env:DB_NAME)-<timestamp>.sql"
Get-Item $dump | Select-Object Length, LastWriteTime
Get-Content $dump -Tail 5
(Select-String -Path $dump -Pattern '^CREATE TABLE').Count
```

A complete `mysqldump` file normally ends with a line similar to:

```text
-- Dump completed on ...
```

The current migration set creates **21 application tables plus the `migrations` table = 22 tables**. Confirm the count against your own installation with:

```bash
php artisan db:show
```

If the dump is truncated, empty, or missing the completion marker, discard it and take another backup.

Record a checksum so you can detect corruption later:

```bash
sha256sum "$BACKUP_DIR/$DB_NAME-<timestamp>.sql.gz"
```

```powershell
$archive = Join-Path $env:BACKUP_DIR "$($env:DB_NAME)-<timestamp>.zip"
Get-FileHash $archive -Algorithm SHA256
```

---

## 5. Restore into a separate database first

This is the required path for verifying a backup. It does **not** touch the live database.

### 5.1 Create a clearly named restore database

```bash
mysql --host="$DB_HOST" --port="${DB_PORT:-3306}" --user="$DB_USER" --password \
  --execute="CREATE DATABASE IF NOT EXISTS ayzora_restore_check CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Use a name that cannot be confused with production, such as `ayzora_restore_check`. Never reuse the production database name for a test.

### 5.2 Import the dump

**Unix:**

```bash
mysql --host="$DB_HOST" --port="${DB_PORT:-3306}" --user="$DB_USER" --password \
  ayzora_restore_check < "$BACKUP_DIR/$DB_NAME-<timestamp>.sql"
```

**Windows PowerShell:**

PowerShell does not support `<` input redirection. Use one of these instead:

```powershell
$dump = Join-Path $env:BACKUP_DIR "$($env:DB_NAME)-<timestamp>.sql"
cmd /c "mysql --host=$env:DB_HOST --port=3306 --user=$env:DB_USER --password ayzora_restore_check < `"$dump`""
```

or, from inside the MySQL client:

```sql
SOURCE <path-to-dump.sql>;
```

If the dump is compressed, decompress it to a temporary file first; the `SOURCE` command does not read gzip archives.

### 5.3 Verify the restored data

Run read-only checks against the restore database. Compare the counts with the source database.

```bash
mysql --host="$DB_HOST" --port="${DB_PORT:-3306}" --user="$DB_USER" --password \
  --execute="
    SELECT 'users' AS table_name, COUNT(*) AS rows_count FROM ayzora_restore_check.users
    UNION ALL SELECT 'categories', COUNT(*) FROM ayzora_restore_check.categories
    UNION ALL SELECT 'products', COUNT(*) FROM ayzora_restore_check.products
    UNION ALL SELECT 'orders', COUNT(*) FROM ayzora_restore_check.orders
    UNION ALL SELECT 'order_items', COUNT(*) FROM ayzora_restore_check.order_items
    UNION ALL SELECT 'stock_movements', COUNT(*) FROM ayzora_restore_check.stock_movements
    UNION ALL SELECT 'audit_logs', COUNT(*) FROM ayzora_restore_check.audit_logs
    UNION ALL SELECT 'model_has_roles', COUNT(*) FROM ayzora_restore_check.model_has_roles;
  "
```

Also check that the schema is current:

```bash
php artisan migrate:status
```

To point the command at the restore database without editing `.env`, set the database name for that command only.

**Unix:**

```bash
DB_DATABASE=ayzora_restore_check php artisan config:clear
DB_DATABASE=ayzora_restore_check php artisan migrate:status
DB_DATABASE=ayzora_restore_check php artisan rbac:health-check
```

**Windows PowerShell:**

```powershell
$env:DB_DATABASE = 'ayzora_restore_check'
php artisan config:clear
php artisan migrate:status
php artisan rbac:health-check
Remove-Item Env:DB_DATABASE
```

If configuration is cached, `config:clear` is required before the environment variable takes effect. After verification, remove the temporary environment variable so later commands use the normal `.env`.

`rbac:health-check` is a useful restore check: it confirms the permission catalogue, role definitions, and Super Admin coverage. If the restored database intentionally has no Super Admin, the health check will fail with a clear message; that is a data-state finding, not a restore failure.

### 5.4 Optional browser smoke test

For a full browser check, run a temporary application instance against the restore database on a different port:

```bash
DB_DATABASE=ayzora_restore_check php artisan serve --port=8001
```

Use a test account, not a real customer's credentials. Do not place test orders or modify records unless the restore copy is disposable. Stop the temporary server when finished.

### 5.5 Clean up

If the restore copy is no longer needed, drop it deliberately:

```sql
DROP DATABASE ayzora_restore_check;
```

Before running this, confirm the database name one more time. Never drop a database whose name you have not verified.

---

## 6. Controlled production restore

Perform this only with explicit approval and a maintenance window.

1. **Announce the maintenance window.**
2. **Put the application in maintenance mode:**
   ```bash
   php artisan down --retry=60
   ```
3. **Stop writers:** stop the scheduler, queue workers, and any background import/export jobs that write to the database.
4. **Take a fresh backup of the current live database** and verify it using §4.4. Do not skip this step.
5. **Identify the exact dump to restore.** Confirm its checksum, timestamp, and source environment.
6. **Restore into the production database** only after the fresh backup is verified. Use the same `mysql` import approach as §5.2, with the production database name.
7. **Run migrations only if needed.** If the dump predates the current code's migrations, run:
   ```bash
   php artisan migrate --force
   ```
   If the dump matches the current schema, do not run migrations just for ceremony.
8. **Clear stale caches:**
   ```bash
   php artisan optimize:clear
   ```
   Rebuild configuration/views if your deployment uses them:
   ```bash
   php artisan config:cache
   php artisan view:cache
   ```
   If you enable route caching, verify it succeeds first; this project defines closure routes.
9. **Run the RBAC health check:**
   ```bash
   php artisan rbac:health-check
   ```
10. **Smoke test read-only paths:** log in with a test admin account, open the dashboard, active orders, archived orders, analytics, and audit log. Avoid creating or changing production records during verification.
11. **Leave maintenance mode:**
    ```bash
    php artisan up
    ```
12. **Monitor** the application log, web server log, and database health. Keep the pre-restore backup until the restore is accepted.

If the restore fails or verification is inconclusive, stay in maintenance mode and restore the fresh pre-restore backup. Do not attempt repeated partial restores without a known-good fallback.

---

## 7. Scheduled backups

### 7.1 Unix cron example

Create a script such as `/usr/local/bin/ayzora-backup.sh`:

```bash
#!/usr/bin/env bash
set -euo pipefail
umask 077

: "${DB_NAME:?set DB_NAME}"
: "${DB_USER:?set DB_USER}"
: "${DB_HOST:=127.0.0.1}"
: "${BACKUP_DIR:=/var/backups/ayzora}"
: "${MYSQL_DEFAULTS_FILE:?set MYSQL_DEFAULTS_FILE}"

stamp="$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP_DIR"

mysqldump \
  --defaults-extra-file="$MYSQL_DEFAULTS_FILE" \
  --host="$DB_HOST" \
  --single-transaction \
  --routines \
  --triggers \
  --events \
  --default-character-set=utf8mb4 \
  --result-file="$BACKUP_DIR/$DB_NAME-$stamp.sql" \
  "$DB_NAME"

gzip "$BACKUP_DIR/$DB_NAME-$stamp.sql"

# Example retention: keep 14 daily compressed dumps.
find "$BACKUP_DIR" -type f -name '*.sql.gz' -mtime +14 -delete
```

Schedule it with cron, for example daily at 02:00:

```cron
0 2 * * * /usr/local/bin/ayzora-backup.sh >> /var/log/ayzora-backup.log 2>&1
```

Adapt the paths, retention, and encryption to your environment. Store a copy off-site.

### 7.2 Windows Task Scheduler example

Use a PowerShell script that calls `mysqldump` with a protected defaults file, verifies the exit code, compresses the dump, and writes a log. Schedule it with **Task Scheduler** using an account with access to the database and backup directory. Do not store the database password directly in the script.

Example outline:

```powershell
$ErrorActionPreference = 'Stop'

$backupDir = $env:BACKUP_DIR
$dbName    = $env:DB_NAME
$stamp     = Get-Date -Format 'yyyyMMdd-HHmmss'
$file      = Join-Path $backupDir "$dbName-$stamp.sql"

& mysqldump --defaults-extra-file=$env:MYSQL_DEFAULTS_FILE `
  --single-transaction --routines --triggers --events `
  --default-character-set=utf8mb4 `
  --result-file=$file $dbName

if ($LASTEXITCODE -ne 0) {
    throw "mysqldump failed with exit code $LASTEXITCODE"
}

Compress-Archive -Path $file -DestinationPath "$file.zip"
Remove-Item $file
```

Test the scheduled task manually before relying on it.

---

## 8. Recovery drill checklist

Run a restore drill on a schedule (for example quarterly) using a recent backup.

- [ ] Backup file exists and is non-zero.
- [ ] Dump contains the completion marker.
- [ ] Checksum recorded and matches.
- [ ] Table count matches the current schema.
- [ ] Restore into a separate database completed without errors.
- [ ] Row counts match the source within the expected backup window.
- [ ] `php artisan migrate:status` shows no unexpected pending migrations.
- [ ] `php artisan rbac:health-check` passes, or the failure is understood.
- [ ] A test admin can log in and open the dashboard, orders, archived orders, analytics, and audit log.
- [ ] Backup is encrypted and stored off-site.
- [ ] Retention and secure deletion policy were applied.
- [ ] The drill date, backup timestamp, restore result, and verifier are recorded.

### Verification log template

| Date | Backup timestamp | Size | SHA-256 | Restored to | Result | Verified by |
|---|---|---|---|---|---|---|
| `<date>` | `<timestamp>` | `<size>` | `<hash>` | `<restore_db>` | `<pass/fail>` | `<name>` |

---

## 9. Troubleshooting

| Symptom | Likely cause | Action |
|---|---|---|
| `Access denied for user` | Wrong credentials or missing privileges | Verify the user/host grant; use a least-privilege account with the required backup/restore rights. |
| `PROCESS privilege` error | MySQL 8.0.21+ restricts tablespace metadata | Add `--no-tablespaces` to `mysqldump`. |
| GTID-related dump error | GTID state cannot be written to the dump | Add `--set-gtid-purged=OFF` on MySQL. |
| Dump file is empty or tiny | Output path/permissions or shell redirection issue | Use `--result-file` and verify the directory is writable. |
| Import stops on a foreign key | Partial or out-of-order restore | Restore the full dump rather than individual tables; do not disable foreign-key checks casually. |
| `Unknown database` | Restore database was not created | Create it first with the correct `utf8mb4` charset/collation. |
| Mojibake or `?` characters after restore | Charset mismatch | Use `--default-character-set=utf8mb4` and a `utf8mb4` database; verify the client connection charset. |
| `rbac:health-check` fails after restore | No Super Admin in the restored data, or role/permission drift | Inspect the output. Grant a Super Admin only if that is the intended state; otherwise investigate the dump. |
| Login works but sessions are invalid | `APP_KEY` differs from the one used when the data was written | Restore the matching `APP_KEY` or accept that users must log in again. |
| Charts do not load | Chart.js CDN is blocked | Self-host Chart.js or allow the CDN in the deployment's content security policy. |

---

## 10. What not to do

- Do not commit a dump, `.env`, or credentials to Git.
- Do not email or share an unencrypted dump.
- Do not restore directly over production without a verified fresh backup.
- Do not run `migrate:fresh`, `db:seed`, or `db:wipe` on production.
- Do not use the `root` database account for routine backups.
- Do not drop a database until you have confirmed its exact name.
- Do not assume a dump is valid because the file exists; verify the completion marker, table count, and checksum.
- Do not restore customer data onto a developer machine without an approved privacy process.
