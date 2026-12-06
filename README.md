# SolidFit

AI-powered personal trainer & nutrition coach. Users enter their InBody results, goals, food preferences and monthly food budget, and SolidFit builds a personalised meal plan and training programme. Free and Pro plans: Pro features are always visible but locked for Free users.

| Part | Stack | Folder |
|---|---|---|
| Website / app | Next.js 15, TypeScript, Tailwind, Framer Motion, next-intl (Arabic RTL + English) | `frontend/` |
| API + admin | Laravel 12, Sanctum, Filament (`/admin`), Prism (LLM providers), Horizon | `backend/` |
| Database | MySQL 8, Redis (queues/cache) | |
| Production | Docker Compose on one server (nginx, php-fpm, queue, scheduler, next, mysql, redis, certbot) | `docker/`, `docker-compose.yml` |
| Old PWA (reference only) | Vanilla JS + Cloudflare Worker | `legacy/` |

## Local development (Laragon + npm)

**Backend**
```sh
cd backend
cp .env.example .env        # DB_* -> Laragon MySQL, database "solidfit"
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve           # or use Laragon's http://solidfit-api.test
php artisan queue:work      # in a second terminal (plan generation runs on the queue)
```
OTP codes are written to `backend/storage/logs/laravel.log` while `OTP driver = log`.

**Frontend**
```sh
cd frontend
cp .env.example .env.local  # NEXT_PUBLIC_API_URL=http://localhost:8000
npm install
npm run dev                 # http://localhost:3000
```

## Production (single server, Docker)
```sh
cp .env.docker.example .env            # domain + DB passwords
cp backend/.env.example backend/.env   # APP_ENV=production, DB_HOST=mysql, REDIS_HOST=redis, QUEUE_CONNECTION=redis
# First TLS certificate (before nginx is running):
docker compose run --rm -p 80:80 --entrypoint certbot certbot certonly --standalone -d your-domain.com
sh deploy.sh
docker compose exec app php artisan key:generate --force   # first deploy only
docker compose exec app php artisan db:seed --force        # first deploy only
```
Backups: add `docker/backup.sh` to the server crontab (see the file header).

## Business rules worth knowing
- **One global AI model** for all users, chosen by the super-admin in `/admin` → AI Settings. Switching it applies immediately.
- **Payments are manual (InstaPay)**: the user uploads a transfer screenshot, and the admin approves it in `/admin` → Payment Requests (promised within 6 hours).
- **Login is passwordless**: phone + OTP over SMS or WhatsApp. The sending driver is set in admin settings.
- **Legal**: Terms, Privacy, Medical Disclaimer and Refund policy are versioned in the admin. Users must accept the current version. Have them reviewed by a lawyer before launch.
