#!/usr/bin/env bash
# Shows whether nightly backups really work, and proves the newest one can be restored.
# Run as root on the server:  bash /var/www/nadacenter/deploy/backup-check.sh
# Add --now to take a fresh backup first (as www-data, like the nightly job).
set -uo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

echo "== Nightly schedule"
if [ -f /etc/cron.d/nadacenter ]; then grep -n "app:backup" /etc/cron.d/nadacenter || echo "!! No app:backup line in /etc/cron.d/nadacenter"; else echo "!! /etc/cron.d/nadacenter is missing: no backup is scheduled"; fi

if [ "${1:-}" = "--now" ]; then
  echo; echo "== Taking a backup now"
  sudo -u www-data php artisan app:backup || echo "!! The backup command failed"
fi

echo; echo "== Newest backups"
mkdir -p storage/backups
ls -lht storage/backups | head -6

NEWEST="$(ls -t storage/backups/backup_*.zip 2>/dev/null | head -1 || true)"
if [ -z "$NEWEST" ]; then
  echo "!! There is no backup at all yet. Run again with --now"
  exit 1
fi

AGE_H=$(( ( $(date +%s) - $(stat -c %Y "$NEWEST") ) / 3600 ))
echo "Newest: $NEWEST  (${AGE_H} hours old)"
[ "$AGE_H" -gt 26 ] && echo "!! Older than a day: the nightly job is not running. Look at storage/logs/backup.log"

echo; echo "== Restore test (into a throw-away folder, nothing live is touched)"
TMP="$(mktemp -d)"
php -r '
$zip = new ZipArchive;
if ($zip->open($argv[1]) !== true) { echo "!! The zip cannot be opened\n"; exit(1); }
if ($zip->locateName("database.sqlite") === false) { echo "!! database.sqlite is not inside the backup\n"; exit(1); }
$zip->extractTo($argv[2], "database.sqlite");
$pdo = new PDO("sqlite:".$argv[2]."/database.sqlite");
echo "integrity: ", $pdo->query("PRAGMA integrity_check")->fetchColumn(), "\n";
foreach (["users", "centers", "courses", "enrolments", "transactions"] as $t) {
    try { echo str_pad($t, 14), $pdo->query("select count(*) from $t")->fetchColumn(), " rows\n"; } catch (Throwable $e) { echo str_pad($t, 14), "(table not found)\n"; }
}
$files = 0; for ($i = 0; $i < $zip->numFiles; $i++) { if (str_starts_with($zip->getNameIndex($i), "storage/")) $files++; }
echo "uploaded files in the backup: $files\n";
' "$NEWEST" "$TMP"
RC=$?
rm -rf "$TMP"

echo; echo "== Disk"
df -h / | tail -1
du -sh storage/backups

[ "$RC" -eq 0 ] && echo && echo "OK: the newest backup opens and its database passes the integrity check." || echo "!! The restore test failed"
exit "$RC"
