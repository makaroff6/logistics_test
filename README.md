# Smart Logistics — Notification Service

Система приёма и отправки уведомлений с идемпотентностью, контролем попыток и историей статусов.

## Обзор

Сервис принимает сообщения через API, распределяет по получателям через каналы (SMS / Email), отслеживает статусы доставки и хранит историю изменений. Поддерживает идемпотентность повторных запросов в пределах суток.

### Основные возможности

- Приём сообщения с произвольным количеством получателей
- Отправка через каналы `sms` и `email` (mock-сервисы)
- Контроль повторных попыток (`SendMessageJob` + `SendMessageLog`)
- История изменения статусов по каждому получателю (`MessageRecipientLog`)
- API для получения полной истории уведомлений подписчика
- Идемпотентность: повторный запрос в те же сутки не создаёт дубликатов

### Стек

| Компонент | Технология |
|---|---|
| Бэкенд | PHP 8.4, Laravel 13.8 |
| База данных | PostgreSQL 18.4 |
| Очереди | RabbitMQ 3.13 |
| Кеш / сессии | Redis (Alpine) |
| Веб-сервер | Nginx 1.24 (Alpine) |
| Тестирование | PHPUnit 12.5, SQLite :memory: |
| Контейнеризация | Docker Compose |

---

## Быстрый старт

### Системные требования

- Docker и Docker Compose
- Bash (Linux / macOS / WSL)

### Запуск окружения

```bash
bash _develop/start
```

Скрипт автоматически:
1. Поднимает контейнеры (PHP-FPM, PostgreSQL, RabbitMQ, Redis, Nginx)
2. Устанавливает Composer-зависимости
3. Выполняет миграции БД

После старта бэкенд доступен на **http://localhost:8090**.

### Остановка окружения

```bash
bash _develop/stop
```

### Запуск тестов

```bash
docker exec -it smart-logistics-fpm php artisan test
```

Только Feature-тесты (интеграционные):
```bash
docker exec -it smart-logistics-fpm php artisan test
```

---

## Архитектура

### Схема данных

```
┌──────────┐       ┌──────────────────┐       ┌───────────┐
│  Message  │───1:N──│ MessageRecipient │───N:1──│ Recipient │
│ (сообщение)│       │  (связь + статус) │       │(получатель)│
└──────────┘       └────────┬─────────┘       └───────────┘
                            │ 1:N
                     ┌──────┴──────────┐
                     │MessageRecipientLog│
                     │  (история статусов)│
                     └─────────────────┘

┌──────────┐
│SendMessageLog│  — логи попыток отправки всего сообщения
│ (попытки)    │
└──────────┘
```

### Модели

| Модель | Таблица | Назначение |
|---|---|---|
| `Message` | `messages` | Сообщение: канал, тип, текст, хеш идемпотентности |
| `Recipient` | `recipients` | Получатель: уникальная пара `(channel, value)` |
| `MessageRecipient` | `message_recipients` | Связь сообщение-получатель + текущий статус + external_id |
| `MessageRecipientLog` | `message_recipient_logs` | История изменения статусов |
| `SendMessageLog` | `send_message_logs` | Лог попыток отправки: количество, последняя ошибка |

### Перечисления (Enums)

**Каналы** (`NotificationChannelEnum`): `sms`, `email`

**Типы уведомлений** (`NotificationTypeEnum`):
- `transaction` — транзакционные (приоритетная очередь)
- `marketing` — маркетинговые рассылки

**Статусы доставки** (`NotificationStatusEnum`):
- `in_queue` — в очереди на отправку
- `sent` — отправлено
- `delivered` — доставлено
- `declined` — отклонено (например, спам-фильтр)

---

## API

Базовый URL: `http://localhost:8090/api`

### 1. Приём сообщения

```
POST /api/receive
```

**Тело запроса** (JSON):
```json
{
    "body": "Текст сообщения",
    "channel": "sms",
    "type": "transaction",
    "recipients": [
        "+79001234567",
        "+79007654321"
    ]
}
```

| Поле | Тип | Обязательное | Описание |
|---|---|---|---|
| `body` | string | да | Текст сообщения |
| `channel` | string | да | Канал: `sms` или `email` |
| `type` | string | да | Тип: `transaction` или `marketing` |
| `recipients` | array | да | Список контактов получателей |

**Ответ**: `200 OK` (без тела) — сообщение принято, поставлено в очередь на отправку.

**Идемпотентность**: повторный запрос с теми же `body`, `channel`, `type`, `recipients` в течение суток не создаёт дубликатов.

**Ошибки валидации**: `422 Unprocessable Entity`

### 2. История уведомлений подписчика

```
GET /api/recipients/{recipient}/notifications
```

**Параметр пути**: `recipient` — ID подписчика (из таблицы `recipients`).

**Ответ** `200 OK`:
```json
{
    "data": {
        "recipient": {
            "id": 1,
            "channel": "sms",
            "value": "+79001234567"
        },
        "notifications": [
            {
                "id": 10,
                "message_id": 5,
                "external_id": "uuid-string",
                "status": "sent",
                "message": {
                    "body": "Текст сообщения",
                    "channel": "sms",
                    "type": "transaction",
                    "created_at": "2026-06-15T10:00:00.000000Z"
                },
                "history": [
                    { "status": "in_queue", "error": null, "created_at": "2026-06-15T09:58:00.000000Z" },
                    { "status": "sent", "error": null, "created_at": "2026-06-15T10:00:00.000000Z" }
                ],
                "created_at": "2026-06-15T09:58:00.000000Z",
                "updated_at": "2026-06-15T10:00:00.000000Z"
            }
        ]
    }
}
```

**Ошибка**: `404 Not Found` — подписчик не найден.

---

## Процесс отправки

```
POST /api/receive
  │
  ▼
ReceiveController::receive()
  │
  ▼
NotificationReceiveService::receive()
  ├─ Проверка идемпотентности (хэш body + channel + type + recipients + дата)
  ├─ Создание Message
  ├─ Upsert Recipients
  ├─ Создание MessageRecipient (статус: in_queue)
  └─ dispatch SendMessageJob
        │
        ▼
      SendMessageJob::handle()
        ├─ SendMessageLogService::create()    — запись лога попытки
        ├─ NotificationSendService::send()
        │   ├─ Для каждого MessageRecipient (in_queue):
        │   │   ├─ Канал-сервис.send() → получает external_id
        │   │   └─ Статус → sent
        │   └─ massUpdate статусов и external_id
        └─ При ошибке:
            ├─ SendMessageLogService::logAttempt() — инкремент попыток
            └─ release(30) — возврат в очередь (до 30 попыток)
```

---

## Сервисы

| Сервис | Расположение | Назначение |
|---|---|---|
| `NotificationReceiveService` | `app/Services` | Приём сообщения, сохранение в БД, диспатч в очередь |
| `NotificationSendService` | `app/Services` | Отправка сообщения получателям, обновление статусов |
| `NotificationChannelServiceFactory` | `app/Services` | Фабрика канальных сервисов (SMS / Email) |
| `RecipientNotificationHistoryService` | `app/Services` | Получение истории уведомлений подписчика |
| `SendMessageLogService` | `app/Services` | CRUD лога попыток отправки |
| `SmsChannelMockService` | `app/Services/Channels/Sms` | Мок-сервис SMS (логирует, возвращает UUID) |
| `EmailChannelMockService` | `app/Services/Channels/Email` | Мок-сервис Email (логирует, возвращает UUID) |

### Jobs

| Job | Назначение |
|---|---|
| `ReceiveMessageJob` | Обработка входящего сообщения (приём + диспатч SendMessageJob) |
| `SendMessageJob` | Отправка сообщения получателям с контролем попыток |

---

## Структура проекта

```
smart_logistics/
├── _develop/                  # Docker-окружение
│   ├── docker-compose.yml
│   ├── start                  # Скрипт запуска
│   ├── stop                   # Скрипт остановки
│   └── php-fpm/               # Конфигурация PHP-FPM
├── app/
│   ├── DTO/                   # Data Transfer Objects
│   │   ├── Internal/          # Внутренние DTO
│   │   ├── Requests/          # DTO запросов
│   │   └── Responses/         # DTO ответов
│   ├── Enums/                 # Перечисления (каналы, типы, статусы)
│   ├── Exceptions/            # Исключения
│   ├── Http/
│   │   ├── Controllers/       # Контроллеры
│   │   ├── Requests/          # FormRequest-валидация
│   │   └── Resources/         # API-ресурсы
│   ├── Jobs/                  # Отложенные задачи
│   ├── Models/                # Eloquent-модели
│   └── Services/              # Бизнес-логика
│       └── Channels/          # Канальные сервисы (SMS, Email)
├── database/
│   └── migrations/            # Миграции БД
├── routes/
│   ├── api.php                # API-маршруты
│   └── web.php                # Web-маршруты
├── tests/
│   ├── Feature/               # Интеграционные тесты
│   │   ├── Jobs/              # Тесты jobs
│   │   └── Services/          # Тесты сервисов
│   └── Unit/                  # Модульные тесты
├── postman_collection.json    # Коллекция запросов Postman
└── phpunit.xml                # Конфигурация PHPUnit
```

---

## Тестирование

### Покрытие интеграционными тестами

```
tests/Feature/
├── Services/
│   ├── SendMessageLogServiceTest               (9 тестов)
│   ├── NotificationChannelServiceFactoryTest   (6 тестов)
│   ├── NotificationReceiveServiceTest          (5 тестов)
│   ├── NotificationSendServiceTest             (5 тестов)
│   └── RecipientNotificationHistoryServiceTest (5 тестов)
└── Jobs/
    ├── SendMessageJobTest                      (3 теста)
    └── ReceiveMessageJobTest                   (3 теста)
```

**Всего: 37 тестов** (PHPUnit 12.5, `RefreshDatabase`, SQLite :memory:).

### Запуск

```bash
# Все тесты
docker exec -it smart-logistics-fpm php artisan test

# Только Feature
docker exec -it smart-logistics-fpm php artisan test --testsuite=Feature

# Конкретный класс
docker exec -it smart-logistics-fpm php artisan test --filter="SendMessageLogServiceTest"
```

---

## Postman-коллекция

Файл `postman_collection.json` в корне проекта содержит 13 запросов:
- **Receive** (7 запросов) — успешные сценарии SMS/Email + валидация
- **Notifications History** (3 запроса) — получение истории
- **Full Flow** (3 запроса) — сквозной сценарий: приём → проверка истории

Импорт: `File → Import → postman_collection.json`

---

## Docker-окружение

### Контейнеры

| Контейнер | Порт | Назначение |
|---|---|---|
| `smart-logistics-nginx` | 8090 → 80 | Веб-сервер |
| `smart-logistics-fpm` | — | PHP-FPM 8.4 |
| `smart-logistics-queue` | — | Очередь (Supervisor) |
| `smart-logistics-db` | 5432 | PostgreSQL 18.4 |
| `smart-logistics-redis` | 6379 | Redis |
| `smart-logistics-rabbitmq` | 5672, 15672 | RabbitMQ |

### Полезные команды

```bash
# Зайти в PHP-контейнер
docker exec -it smart-logistics-fpm bash

# Выполнить миграции
docker exec -it smart-logistics-fpm php artisan migrate

# Tinker (интерактивная консоль)
docker exec -it smart-logistics-fpm php artisan tinker

# Очистить кеш
docker exec -it smart-logistics-fpm php artisan cache:clear
docker exec -it smart-logistics-fpm php artisan config:clear
```
