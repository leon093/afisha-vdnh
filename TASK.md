# Афиша событий ВДНХ — backend

## План решения

**Стек:** PHP 8.3, Laravel 13, Orchid Platform 14 (админ-CMS), SQLite (портативный запуск; конфиг под MySQL/PostgreSQL в `.env`), PHPUnit 11.

### 1. Схема данных

| Таблица | Назначение |
|---|---|
| `categories` | Категории афиши: `name`, `slug`, `description`, `sort_order` |
| `events` | События: `title`, `slug`, `description`, `venue`, `starts_at`, `ends_at`, `price_from`, `image_url`, `is_published` |
| `category_event` | Many-to-many: событие может входить в несколько категорий (нужно для фильтра `categories[]`) |
| `users`, `roles`, `role_users` | Пользователи/роли Orchid (админка) |

### 2. Публичный API (JSON, без авторизации)

| Метод | Назначение |
|---|---|
| `GET /api/events` | Список опубликованных событий: фильтр `categories[]` (slug, ИЛИ-логика), `date_from`, `date_to` (пересечение интервалов), пагинация `page`, `per_page` (1–100, по умолчанию 15) |
| `GET /api/events/{slug}` | Карточка опубликованного события |
| `GET /api/categories` | Категории + счётчик опубликованных событий |
| `GET /api/openapi.json` | OpenAPI-спецификация (JSON-импорт для Swagger) |

Валидация — `EventIndexRequest`, ответы — API Resources (`data` + `links` + `meta` стандартной пагинации Laravel), даты в ISO 8601.

### 3. CMS Orchid

- Экраны списка/создания/редактирования/удаления для событий и категорий (`app/Orchid/Screens/...`).
- Фильтры списка событий: категория, период начала, публикация, поиск по названию.
- Меню «Афиша» и permissions `platform.afisha.*` в `PlatformProvider`.
- Автослаг с транслитерацией и гарантией уникальности.

### 4. Сидинг

- `CategorySeeder` — 10 тематических категорий ВДНХ.
- `EventSeeder` — 40 реалистичных событий (выставки, концерты, фестивали, экскурсии, мастер-классы, спектакли, ярмарки, лекции, спорт, детские), даты распределены относительно текущей даты; идемпотентно (`updateOrCreate` + `sync`).
- `AdminUserSeeder` — администратор Orchid + роль со всеми правами.

### 5. Swagger

`docs/openapi.json` — OpenAPI 3.0.3 со схемами, параметрами, примерами и кодами ответов (200/404/422). Импортируется в Swagger Editor / Swagger UI / Postman. Валидация — `npx @apidevtools/swagger-cli validate`.

### 6. Тесты и проверка

Feature-тесты API: фильтрация по одной/нескольким категориям, диапазон дат (пересечение интервалов), скрытие неопубликованных, пагинация, валидация, карточка события. Прогон `php artisan test`, миграции + сидинг, smoke-проверка `php artisan serve` + `curl`.

### 7. Публикация

Git-репозиторий готов к push на GitHub (`.gitignore` Laravel), README с инструкцией запуска, описанием API и командами публикации. Коммит/push выполняются только после подтверждения разработчика.

---

## ТЗ (исходное)

Написать backend для Афиши событий https://vdnh.ru/ (фронтенд не требуется):

1. **API-метод фильтрации событий** — по нескольким категориям и промежутку дат; список событий с пагинацией.
2. **Сидинг** — посев данных для категорий и событий.
3. **CMS Orchid** (https://orchid.software/) — создание/редактирование событий и категорий.
4. **Публикация кода** — открытый репозиторий (GitHub), плюс JSON-импорт для Swagger.

Требование к оформлению: план решения — вверху ТЗ (данный документ).

---

## Статус реализации (27.11.2026)

- [x] Схема данных: `categories`, `events`, `category_event`, миграции + индексы.
- [x] API: `GET /api/events` (фильтры `categories[]`, `date_from`, `date_to`, пагинация), `GET /api/events/{slug}`, `GET /api/categories`, `GET /api/openapi.json`.
- [x] CMS Orchid: CRUD событий и категорий, фильтры, публикация, автогенерация уникальных slug, меню, права `platform.afisha.*`.
- [x] Сидинг: 10 категорий, 45 событий (даты относительно текущей даты), администратор CMS; идемпотентно.
- [x] OpenAPI 3.0.3: `docs/openapi.json`, все `$ref` валидны, отдаётся приложением.
- [x] Тесты: `php artisan test` — 14 passed (83 assertions).
- [x] Апгрейд Laravel 11 → **13.44.1** (Orchid 14.53 поддерживает Laravel 13); тесты, миграции, сидинг и Orchid проверены после апгрейда.
- [x] Docker: backend (PHP 8.3 + Apache) и frontend (Node 22 → nginx), `compose.yaml`, `Makefile`, `.env.docker.example`; `docker compose config` валиден.
- [x] Оптимизация: индексы `event_id/category_id` и `is_published/ends_at`, диапазонные фильтры дат вместо `whereDate`, одна проверка категорий, batch-сидер (5 запросов вместо 91), throttle API, устранён дубль CORS в OSPanel.
- [x] Smoke-проверка: API 200/422/404, вход и CRUD в Orchid, публикация события через CMS видна в API.
- [ ] Публикация на GitHub — ожидает подтверждения разработчика (коммит/push не выполнялись).

