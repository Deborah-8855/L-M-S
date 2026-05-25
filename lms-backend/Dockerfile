FROM php:8.4-fpm

# System deps + PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip curl ca-certificates \
    libpq-dev libzip-dev \
  && docker-php-ext-install pdo_pgsql zip bcmath \
  && pecl install redis \
  && docker-php-ext-enable redis \
  && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# PHP upload/time limits
COPY ./docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www

# Self-heal on start:
# - install vendor if missing
# - ensure storage/logs + framework dirs exist
# - try to fix permissions for common Docker volume scenarios
CMD ["sh", "-lc", "\
  set -e; \
  if [ ! -f vendor/autoload.php ]; then \
    echo 'vendor/ missing -> running composer install...'; \
    composer install --no-interaction --prefer-dist; \
  fi; \
  mkdir -p storage/logs storage/framework/{cache,sessions,views} bootstrap/cache; \
  chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true; \
  chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true; \
  # If host-mounted perms still block writes (common on Windows/WSL), fall back to stderr logging \
  if [ ! -w storage/logs ]; then \
    echo 'storage/logs not writable; forcing LOG_CHANNEL=stderr for container runtime'; \
    export LOG_CHANNEL=stderr; \
  fi; \
  php-fpm \
"]