#!/bin/sh
# Pull the latest code, rebuild the images and migrate. Run on the server from the repo root.
set -e

git pull --ff-only
docker compose build
docker compose up -d
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan horizon:terminate || true
docker compose exec -T app php artisan optimize

echo "SolidFit deployed."
