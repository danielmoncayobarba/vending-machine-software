#!/bin/sh
set -e

# Sync dependencies on every start: vendor/ lives in a named volume, so this
# installs everything on the first run and, after a pull that changes
# composer.lock, brings it up to date. When nothing changed it is a no-op.
composer install --prefer-dist --no-progress --no-interaction

# compose.yaml already waits for the db healthcheck; retrying for a while only
# covers a database restarted underneath a running stack. A deadline rather
# than a number of attempts, because one failed DNS lookup can take seconds.
deadline=$(($(date +%s) + 30))
until bin/console dbal:run-sql --quiet 'SELECT 1' >/dev/null 2>&1; do
    if [ "$(date +%s)" -ge "$deadline" ]; then
        echo "app-entrypoint: the database is not reachable (check DATABASE_URL and the db service)." >&2
        bin/console dbal:run-sql 'SELECT 1' >&2 || true
        exit 1
    fi
    sleep 1
done

# Apply pending migrations so the schema is ready without manual steps; it does
# nothing when the database is already up to date.
bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

# Create the demo machine so the API is usable right away; a machine that
# already exists is left as it is.
bin/console vending:seed

exec "$@"
