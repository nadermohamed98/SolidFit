# nginx with Laravel's public assets (Filament CSS/JS, images) baked in.
FROM nginx:1.27-alpine
COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY backend/public /var/www/backend/public
