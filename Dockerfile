# syntax=docker/dockerfile:1
#
# Portal eUprava — full-stack image (React build served by Laravel).
# Stage 1 builds the Create React App bundle; stage 2 runs Laravel (PHP 8.2)
# and serves the compiled SPA from public/ together with the /api routes.

###############################################
# Stage 1 — Build the React (CRA) frontend
###############################################
FROM node:22-alpine AS frontend
WORKDIR /app

# CRA: do not treat warnings as errors and skip the eslint plugin during build.
ENV CI=false
ENV DISABLE_ESLINT_PLUGIN=true

COPY portal-euprava-frontend/package.json portal-euprava-frontend/package-lock.json ./
RUN npm ci

COPY portal-euprava-frontend/ ./
RUN npm run build

###############################################
# Stage 2 — Laravel app + serve the SPA
###############################################
FROM php:8.2-cli AS app
WORKDIR /var/www/html

# PHP extensions: pdo_sqlite (database), dom/mbstring/gd (barryvdh/laravel-dompdf).
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN chmod +x /usr/local/bin/install-php-extensions \
    && install-php-extensions pdo_sqlite mbstring dom gd zip bcmath

# Composer binary.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install PHP dependencies first (Docker layer cache).
# NOTE: dev deps are kept on purpose — the seeders rely on fakerphp/faker.
# Retry a few times: codeload.github.com occasionally returns transient errors.
COPY portal-euprava/composer.json portal-euprava/composer.lock ./
RUN for i in 1 2 3 4 5; do \
        composer install --no-interaction --no-scripts --optimize-autoloader --prefer-dist && exit 0; \
        echo "composer install failed (attempt $i) — retrying in 5s..."; \
        sleep 5; \
    done; \
    echo "composer install failed after 5 attempts" && exit 1

# Application source.
COPY portal-euprava/ ./

# Rebuild the optimized autoloader now that app/database code is present.
RUN composer dump-autoload --optimize --no-scripts

# Drop the compiled React bundle into public/ (index.php stays in place).
COPY --from=frontend /app/build/ ./public/

# Container entrypoint (env + key + migrate/seed + serve).
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 10000
ENTRYPOINT ["docker-entrypoint.sh"]
