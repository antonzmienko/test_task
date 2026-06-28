#!/bin/bash
set -euo pipefail

test_db="${MYSQL_DATABASE}_test"

mysql --protocol=socket -uroot -p"${MYSQL_ROOT_PASSWORD}" <<-EOSQL
CREATE DATABASE IF NOT EXISTS \`${test_db}\`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

GRANT CREATE, DROP ON *.* TO '${MYSQL_USER}'@'%';
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE}\\_test%\`.* TO '${MYSQL_USER}'@'%';

FLUSH PRIVILEGES;
EOSQL
