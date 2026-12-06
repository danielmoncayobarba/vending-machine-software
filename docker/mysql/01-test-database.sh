#!/bin/bash
# Run by the MySQL image entrypoint on the first start, after it has created
# MYSQL_DATABASE and MYSQL_USER. Symfony's test environment appends "_test" to
# the database name (config/packages/doctrine.yaml), so the application user
# gets the same privileges on that database.
# The plain mysql client (not the entrypoint's helpers) keeps this working
# whether the entrypoint sources the file or, through a bind mount that reports
# every file as executable, runs it.
set -e

MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql --protocol=socket --user=root <<SQL
CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE}_test\`;
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE}_test\`.* TO '${MYSQL_USER}'@'%';
SQL
