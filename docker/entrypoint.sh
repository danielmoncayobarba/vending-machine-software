#!/bin/sh
set -e

# Sync dependencies on every start: vendor/ lives in a named volume, so this
# installs everything on the first run and, after a pull that changes
# composer.lock, brings it up to date. When nothing changed it is a no-op.
composer install --prefer-dist --no-progress --no-interaction

exec "$@"
