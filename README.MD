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

## Нагрузочное тестирование (JMeter)

**Подготовка данных (один раз перед прогоном):**
```
./scripts/setup_for_local.sh
```

**Запуск** — из корня репозитория:
```
jmeter -n -t jmeter/async_load/async_load.jmx -l jmeter/async_load/log/log.jtl -e -o jmeter/async_load/report
```

**Примечания:**
- Запускать только из корня проекта (путь к `data/jmeter/orders.csv` относительный).
- Если в `.env` изменён `HTTP_PORT` (например `8080`), в `.jmx` нужно поменять порт с `80` на тот же.
- Папки `log/` и `report/` создаются JMeter автоматически.
