# Miractal — Currency Exchange Rate Service

REST API на чистом PHP 8.3, возвращает курсы валют ЦБ РФ. Аутентификация через OAuth2 password grant (JWT, TTL 4 часа).

**Стек:** PHP 8.3, MySQL 8, Redis, Nginx, Docker. Без фреймворков. `league/oauth2-server`, `nyholm/psr7`, `predis/predis`.

---

## Быстрый старт (с нуля)

### 1. Требования

Установите на компьютер:
- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (включает Docker Compose)
- Git

Проверьте что всё работает:
```bash
docker --version
docker compose version
```

### 2. Клонирование репозитория

```bash
git clone <url-репозитория>
cd Miractal
```

### 3. Первоначальная настройка

Запустите скрипт — он сгенерирует RSA-ключи и случайные пароли для БД:

```bash
sh setup.sh
```

После выполнения в папке `secrets/` появятся все необходимые файлы. Эта папка не попадает в git — генерируется локально на каждом компьютере.

### 4. Запуск

```bash
docker compose up --build
```

При первом запуске Docker скачает образы, соберёт контейнер, применит миграции БД и создаст тестового пользователя. Это занимает 1-2 минуты.

Сервис доступен по адресу: **http://localhost:8000**

---

## Работа с API

### Шаг 1 — Получить токен доступа

```bash
curl -X POST http://localhost:8000/oauth/token \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=password&username=admin&password=password&client_id=currency-client&client_secret=currency-secret"
```

Ответ:
```json
{
  "token_type": "Bearer",
  "expires_in": 14400,
  "access_token": "eyJ0eXAiOiJKV1Qi..."
}
```

Токен действует 4 часа. Сохраните значение `access_token`.

### Шаг 2 — Запросить курсы валют

Подставьте токен в заголовок `Authorization`:

```bash
curl "http://localhost:8000/api/currencies?date_from=2024-01-10" \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1Qi..."
```

#### Параметры запроса

| Параметр        | Обязательный | Описание |
|-----------------|:---:|---|
| `date_from`     | да | Дата в формате `YYYY-MM-DD` |
| `date_to`       | нет | Дата в формате `YYYY-MM-DD`; если не указана — возвращается только `date_from` |
| `currency_code` | нет | Код валюты ISO 4217 (например `USD`); если не указан — возвращаются все валюты |

#### Примеры

Курс USD за один день:
```bash
curl "http://localhost:8000/api/currencies?date_from=2024-01-10&currency_code=USD" \
  -H "Authorization: Bearer <token>"
```

Все валюты за диапазон дат:
```bash
curl "http://localhost:8000/api/currencies?date_from=2024-01-10&date_to=2024-01-19" \
  -H "Authorization: Bearer <token>"
```

Ответ:
```json
{
  "2024-01-10": {
    "USD": {
      "char_code": "USD",
      "num_code": "840",
      "name": "Доллар США",
      "nominal": 1,
      "rate": 89.6537,
      "rate_per_unit": 89.6537
    }
  }
}
```

#### Поведение при ошибках

| Ситуация | HTTP-код | Ответ |
|---|:---:|---|
| Не передан `date_from` | 422 | `{"error": "Validation", ...}` |
| Неверный формат даты | 422 | `{"error": "Validation", ...}` |
| В диапазоне нет рабочих дней | 422 | `{"error": "Validation", ...}` |
| ЦБ недоступен | 503 | `{"error": "Service Unavailable", ...}` |
| Нет токена или токен истёк | 401 | `{"error": "Unauthorized", ...}` |

> **Важно:** выходные дни пропускаются автоматически. Максимум 10 рабочих дней за один запрос.

---

## Управление сервисом

```bash
docker compose up -d          # запустить в фоне
docker compose down           # остановить
docker compose up --build     # пересобрать после изменений в коде
docker compose restart        # перезапустить контейнеры
```

## Запуск тестов

```bash
docker compose exec app vendor/bin/phpunit
```

---

## Архитектурные решения

- **Stateless JWT** — токены не хранятся в БД, refresh tokens отключены
- **Docker Secrets** — все секреты (RSA-ключи, пароли БД) монтируются через `/run/secrets/`, не в env vars
- **Redis-кэш** — 1 час для сегодняшней даты, 30 дней для исторических
- **Изоляция ошибок по датам** — если ЦБ недоступен для одной даты, остальные не затрагиваются
- **ЦБ отдаёт XML в Windows-1251** — конвертируется в UTF-8 + патчится заголовок XML перед парсингом
