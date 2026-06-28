#!/bin/bash

set -e

docker compose exec symfony php -dmemory_limit=-1 bin/console c:c
docker compose exec symfony php -dmemory_limit=-1 bin/console doctrine:database:drop --if-exists --force
docker compose exec symfony php -dmemory_limit=-1 bin/console doctrine:database:create
docker compose exec symfony php -dmemory_limit=-1 bin/console doctrine:migrations:migrate --no-interaction
docker compose exec symfony php bin/console doctrine:fixtures:load --no-debug --no-interaction --group=sql
