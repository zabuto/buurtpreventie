#!/bin/bash
# The image grants the app user only MYSQL_DATABASE, so on an empty data volume this grants every database that has
# its name as a prefix too.
#
# The image sources a non-executable script and executes an executable one, and Docker Desktop shows every mounted file
# as executable to root, so this script is executable in Git too and talks to the server through the client, without
# the image's helper functions.
set -euo pipefail

MYSQL_PWD="${MARIADB_ROOT_PASSWORD:-$MYSQL_ROOT_PASSWORD}" mariadb --user=root <<-EOSQL
	GRANT ALL PRIVILEGES ON \`${MARIADB_DATABASE:-$MYSQL_DATABASE}\_%\`.* TO '${MARIADB_USER:-$MYSQL_USER}'@'%';
EOSQL
