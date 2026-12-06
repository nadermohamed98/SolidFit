#!/bin/sh
# Nightly MySQL backup, keeps 14 days. Add to the server's crontab:
#   0 3 * * * cd /path/to/SolidFit && sh docker/backup.sh
set -e
. ./.env

STAMP=$(date +%Y-%m-%d_%H%M)
docker compose exec -T mysql sh -c "mysqldump -u root -p\"\$MYSQL_ROOT_PASSWORD\" --single-transaction --routines $DB_DATABASE | gzip > /backups/solidfit_$STAMP.sql.gz"
find ./docker/backups -name 'solidfit_*.sql.gz' -mtime +14 -delete
