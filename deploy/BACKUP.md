# Backups and restore

What is protected: the database (`database/database.sqlite`) and every uploaded file (receipts, logos, course images, documents).
The nightly job `php artisan app:backup` (cron, 03:00) writes `storage/backups/backup_YYYY-MM-DD_HHMMSS.zip` and keeps 14 days.

A backup that sits only on the server is not enough: if the server or its disk is lost, the backups go with it.
So there are three layers:

1. Nightly zip on the server (already scheduled by `setup-server.sh`).
2. A copy pulled to the owner's PC every morning (`pull-backups.ps1`).
3. Hetzner server backups (a full daily image kept by Hetzner), switched on in the Hetzner console.

## One-time setup on the server (as root)

```bash
cd /var/www/nadacenter && bash deploy/backup-check.sh --now
```

It must end with `OK: the newest backup opens and its database passes the integrity check.`

### A read-only user for the PC to fetch with

```bash
adduser --disabled-password --gecos "" backupfetch
mkdir -p /home/backupfetch/.ssh && chmod 700 /home/backupfetch/.ssh
```

On the PC (PowerShell) create a key just for this, then show the public half:

```powershell
ssh-keygen -t ed25519 -f "$env:USERPROFILE\.ssh\nadacenter_backup" -N '""' -C nadacenter-backup
Get-Content "$env:USERPROFILE\.ssh\nadacenter_backup.pub"
```

Back on the server, put that one line into the user's file (replace the text between the quotes):

```bash
echo "PASTE-THE-PUBLIC-KEY-LINE-HERE" > /home/backupfetch/.ssh/authorized_keys
chmod 600 /home/backupfetch/.ssh/authorized_keys && chown -R backupfetch:backupfetch /home/backupfetch/.ssh
```

Only the public line goes to the server. Never send the private key (the file without `.pub`) to anyone.

### On the PC

```powershell
cd C:\Users\Admin\source\repos\educonnect-academy
powershell -ExecutionPolicy Bypass -File deploy\pull-backups.ps1 -Server SERVER-IP -Schedule
```

Copies land in `Documents\nadacenter-backups`.

## Keep the application key safe

`.env` holds `APP_KEY`. Settings saved encrypted (mail, PayPal and Moyasar keys) cannot be read without it,
and the backup deliberately does not contain `.env`. Copy `APP_KEY` into your password manager once.

## Restore (only after a real loss; practise on a spare folder first)

```bash
cd /var/www/nadacenter
php artisan down
unzip -o /path/to/backup_YYYY-MM-DD_HHMMSS.zip -d /tmp/restore
cp /tmp/restore/database.sqlite database/database.sqlite
mkdir -p storage/app/public storage/app/private
cp -r /tmp/restore/storage/public/. storage/app/public/
[ -d /tmp/restore/storage/private ] && cp -r /tmp/restore/storage/private/. storage/app/private/
chown -R www-data:www-data database storage
php artisan up
```

On a brand-new server: run `deploy/setup-server.sh` first, restore the same `.env` (with the same `APP_KEY`), then the steps above.
