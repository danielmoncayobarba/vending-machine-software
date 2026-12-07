# Development image: FrankenPHP (Caddy + PHP 8.4) in classic mode, no worker.
FROM dunglas/frankenphp:1-php8.4

ARG UID=1000
ARG GID=1000

# unzip lets Composer extract packages natively instead of through ext-zip.
# pcntl lets the Messenger worker catch SIGTERM and finish the message in hand
# before stopping, instead of being killed halfway.
RUN apt-get update \
    && apt-get install --yes --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions intl zip opcache pcov pdo_mysql pcntl \
    && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/app-entrypoint

# Run as an unprivileged user whose UID/GID can match the host owner of the
# bind-mounted project, so files created inside the container stay editable.
# vendor/ and var/ are created here so the named volumes mounted on them
# (see compose.yaml) inherit the app user as owner.
# --non-unique: the host IDs may already exist in the image (macOS users
# belong to GID 20, which Debian assigns to "dialout").
RUN groupadd --non-unique --gid "$GID" app \
    && useradd --non-unique --uid "$UID" --gid app --create-home app \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && mkdir -p /app/vendor /app/var \
    && chown -R app:app /config/caddy /data/caddy /app

USER app
WORKDIR /app

EXPOSE 80

ENTRYPOINT ["app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
