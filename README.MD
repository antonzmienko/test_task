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
