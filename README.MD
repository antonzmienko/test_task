Установка проекта:
```
docker compose build --pull --no-cache
```

Запуск проекта:
```
docker compose up --wait
cp .env.example .env
docker compose exec symfony php bin/console secrets:generate-key
```

Для изменения портов в ``.env`` нужно указать следующие переменные окружения:
```
HTTP_PORT=8080
HTTPS_PORT=8443
```

## Pre-commit

Перед каждым `git commit` автоматически запускаются php-cs-fixer (check), phpstan и unit-тесты.

Активация хука (выполняется автоматически при `composer install` / `composer update`):
```
composer install-git-hooks
```
или вручную:
```
git config core.hooksPath .githooks
```

Запуск проверок без коммита:
```
composer pre-commit
```
или через Docker:
```
docker compose exec symfony composer pre-commit
```

Пропустить хук для одного коммита:
```
git commit --no-verify
```
