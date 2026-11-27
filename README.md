# Афиша событий ВДНХ — backend

Backend-приложение афиши событий ВДНХ: публичный JSON API с фильтрацией по категориям и промежутку дат, пагинацией, CMS [Orchid Platform](https://orchid.software/) для управления событиями и категориями, сидинг демо-данных и OpenAPI-спецификация для Swagger.

План решения и исходное ТЗ — в [TASK.md](TASK.md).

## Стек

- PHP 8.2+ (проверено на PHP 8.3)
- Laravel 13
- Orchid Platform 14 (админ-CMS)
- SQLite по умолчанию (легко переключить на MySQL/PostgreSQL через `.env`)
- PHPUnit 11

## Возможности

- `GET /api/events` — список опубликованных событий с фильтрами:
  - `categories[]` — одна или несколько категорий (slug), логика ИЛИ;
  - `date_from`, `date_to` — промежуток дат (включительно), учитывается пересечение интервалов (длящееся событие попадает в выборку, если оно идёт в этот период);
  - `page`, `per_page` (1–100, по умолчанию 15) — пагинация.
- `GET /api/events/{slug}` — карточка опубликованного события.
- `GET /api/categories` — категории с количеством опубликованных событий.
- `GET /api/openapi.json` — OpenAPI 3.0.3 спецификация (JSON).
- CMS Orchid (`/admin`): CRUD событий и категорий, фильтры списка событий по категории/названию/датам, публикация, автогенерация уникальных slug, меню и права доступа.
- Сидинг: 10 категорий и 45 событий (даты рассчитываются от текущей даты), администратор CMS.

## Требования

- PHP 8.2+ с расширениями `pdo_sqlite` (или `pdo_mysql`/`pdo_pgsql`), `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `curl`;
- Composer 2;
- Node.js не требуется для работы API и CMS (сборка фронтенда не нужна).

## Установка

```bash
git clone <repository-url> afisha-vdnh
cd afisha-vdnh

composer install
php artisan orchid:publish   # CSS/JS админки в public/vendor/orchid
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate

# SQLite: создать файл БД (если его нет)
# Linux/macOS:
touch database/database.sqlite
# Windows (PowerShell):
# New-Item database/database.sqlite -ItemType File

php artisan migrate --seed
php artisan serve
```

Приложение будет доступно по адресу `http://localhost:8000`.

Для MySQL/PostgreSQL измените `DB_*` переменные в `.env` и выполните `php artisan migrate --seed` заново.

### Доступ в CMS Orchid

- URL: `http://localhost:8000/admin`
- E-mail: `admin@afisha.local`
- Пароль: `password`

Учётные данные задаются переменными `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` при запуске `AdminUserSeeder`. **Смените пароль перед публикацией в открытый доступ.**

### Запуск через Open Server Panel (Windows)

Разместите проект в `C:\OSPanel\home\afisha-vdnh` и создайте файл `C:\OSPanel\home\afisha-vdnh\.osp\project.ini`:

```ini
[afisha-vdnh.local]

php_engine = PHP-8.3
public_dir = {base_dir}\public
ssl = off
```

Перезапустите OSPanel — домен `afisha-vdnh.local` и запись в `hosts` добавятся автоматически. В `.env` укажите `APP_URL=http://afisha-vdnh.local` и выполните `php artisan optimize:clear`.

## Сидинг

```bash
php artisan migrate:fresh --seed   # пересоздать БД и засеять данные
php artisan db:seed                # только сидинг (идемпотентно)
php artisan db:seed --class=CategorySeeder
php artisan db:seed --class=EventSeeder
php artisan db:seed --class=AdminUserSeeder
```

- `CategorySeeder` — 10 категорий: выставки, концерты, фестивали, экскурсии, мастер-классы, спектакли, ярмарки, лекции, спорт, детям.
- `EventSeeder` — 45 событий ВДНХ с привязкой к 1–3 категориям; даты начала/окончания рассчитываются относительно даты запуска сидера (есть прошедшие, текущие и будущие события; 3 события — черновики, не видны в API).
- `AdminUserSeeder` — администратор Orchid и роль `admin` с правами на события, категории, пользователей и роли.

Все сидеры идемпотентны: повторный запуск обновляет записи по `slug`/`email` и не создаёт дубликаты.

## API

Базовый префикс — `/api`. Авторизация не требуется, все ответы — JSON. В API попадают только опубликованные события (`is_published = true`). Без `date_from` отдаются все опубликованные события, включая прошедшие; для актуальной афиши передавайте `date_from`.

### `GET /api/events`

| Параметр | Тип | Обязательный | Описание |
|---|---|---|---|
| `categories[]` | string[] | нет | Slug-и категорий (до 20). Логика ИЛИ: событие достаточно входит в одну из них. Несуществующий slug — ошибка 422. |
| `date_from` | `YYYY-MM-DD` | нет | Начало промежутка (включительно). |
| `date_to` | `YYYY-MM-DD` | нет | Конец промежутка (включительно); не может быть раньше `date_from`. |
| `per_page` | integer | нет | Элементов на странице, 1–100. По умолчанию 15. |
| `page` | integer | нет | Номер страницы, по умолчанию 1. |

Событие попадает в промежуток, если его интервал `[starts_at; ends_at]` пересекается с `[date_from; date_to]`.

Примеры:

```bash
# Все опубликованные события (первые 15)
curl "http://localhost:8000/api/events"

# События категорий «выставки» и/или «концерты» с 1 по 31 декабря 2026
curl -G "http://localhost:8000/api/events" \
  --data-urlencode "categories[]=vystavki" \
  --data-urlencode "categories[]=koncerty" \
  --data-urlencode "date_from=2026-12-01" \
  --data-urlencode "date_to=2026-12-31" \
  --data-urlencode "per_page=20" \
  --data-urlencode "page=1"
```

Ответ (структура стандартной пагинации Laravel):

```json
{
  "data": [
    {
      "id": 1,
      "title": "Выставка «Россия»",
      "slug": "vystavka-rossiya",
      "description": "Главная выставка страны: достижения регионов, культура и история в одном пространстве.",
      "venue": "Павильон № 1 «Центральный»",
      "starts_at": "2026-11-27T10:00:00+03:00",
      "ends_at": "2027-03-27T10:00:00+03:00",
      "price_from": 0,
      "image_url": "https://picsum.photos/seed/vystavka-rossiya/1200/800",
      "categories": [
        { "id": 1, "name": "Выставки", "slug": "vystavki", "description": "..." }
      ],
      "created_at": "2026-11-27T13:10:00+03:00",
      "updated_at": "2026-11-27T13:10:00+03:00"
    }
  ],
  "links": {
    "first": "http://localhost:8000/api/events?page=1",
    "last": "http://localhost:8000/api/events?page=3",
    "prev": null,
    "next": "http://localhost:8000/api/events?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 3,
    "links": [],
    "path": "http://localhost:8000/api/events",
    "per_page": 15,
    "to": 15,
    "total": 42
  }
}
```

Ошибки валидации — HTTP 422 в формате Laravel:

```json
{
  "message": "The date to field must be a date after or equal to date from.",
  "errors": {
    "date_to": ["The date to field must be a date after or equal to date from."]
  }
}
```

### `GET /api/events/{slug}`

Карточка опубликованного события по slug (`{"data": {...}}`). Для несуществующего или неопубликованного события — HTTP 404.

```bash
curl "http://localhost:8000/api/events/vystavka-rossiya"
```

### `GET /api/categories`

Все категории, отсортированные по `sort_order` и названию, с количеством опубликованных событий:

```json
{
  "data": [
    {
      "id": 1,
      "name": "Выставки",
      "slug": "vystavki",
      "description": "Постоянные и временные экспозиции павильонов и музеев ВДНХ.",
      "events_count": 12
    }
  ]
}
```

## Swagger / OpenAPI

Спецификация OpenAPI 3.0.3 лежит в [`docs/openapi.json`](docs/openapi.json) и отдаётся приложением по адресу `GET /api/openapi.json`.

Как использовать:

1. **Swagger Editor** — откройте https://editor.swagger.io, меню `File → Import file` и выберите `docs/openapi.json` (или вставьте содержимое JSON).
2. **Swagger UI** — укажите в конфиге URL спецификации `http://localhost:8000/api/openapi.json`.
3. **Postman** — `Import → File` (OpenAPI 3.0) → `docs/openapi.json`.

В спецификации описаны параметры фильтрации, схемы `Event`, `Category`, пагинация, ошибки 404/422 и примеры ответов.

## CMS Orchid

После входа в `/admin` доступны разделы меню «Афиша»:

- **События** (`/admin/afisha/events`) — список с фильтрами (категория, название, даты), сортировкой и пагинацией; создание, редактирование, удаление.
- **Категории** (`/admin/afisha/categories`) — список с количеством событий; создание, редактирование, удаление.

При сохранении:
- slug генерируется из названия (с транслитерацией кириллицы: «Выставка "Россия"» → `vystavka-rossiya`), при коллизии добавляется суффикс `-2`, `-3` и т.д.;
- событие можно привязать к нескольким категориям, указать даты начала/окончания, цену, место проведения, ссылку на изображение и флаг публикации;
- черновики (`is_published = false`) не попадают в публичный API и карточку события.

Права: `platform.afisha.events`, `platform.afisha.categories` (роль `admin` создаётся сидером).

## Тесты

```bash
php artisan test
```

Feature-тесты (`tests/Feature/Api/EventApiTest.php`) проверяют:

- пагинацию и структуру ответа (`data`/`links`/`meta`);
- фильтрацию по одной и нескольким категориям (ИЛИ);
- фильтрацию по промежутку дат с учётом пересечения интервалов;
- скрытие неопубликованных событий;
- валидацию параметров (неизвестная категория, неверный формат дат, `date_to < date_from`, `per_page` вне 1–100);
- карточку события и 404 для черновика/неизвестного slug;
- счётчик опубликованных событий в категориях;
- доступность OpenAPI-спецификации.

## Структура проекта

```
app/
├── Http/
│   ├── Controllers/Api/       # EventController, CategoryController, DocsController
│   ├── Requests/Api/          # EventIndexRequest (валидация фильтров)
│   └── Resources/             # EventResource, CategoryResource
├── Models/                    # Event, Category (many-to-many, scopes фильтрации)
└── Orchid/
    ├── Concerns/              # GeneratesUniqueSlug
    ├── Filters/               # CategoryFilter
    ├── Layouts/               # EventEditLayout, CategoryEditLayout, EventFiltersLayout
    ├── Screens/               # списки и формы событий/категорий
    └── PlatformProvider.php   # меню и права
database/
├── factories/                 # EventFactory, CategoryFactory
├── migrations/                # categories, events, category_event
└── seeders/                   # CategorySeeder, EventSeeder, AdminUserSeeder
docs/openapi.json              # OpenAPI 3.0.3
routes/api.php                 # публичное API
routes/platform.php            # маршруты CMS
tests/Feature/Api/             # feature-тесты API
TASK.md                        # план решения + ТЗ
```

## Docker (backend + frontend)

Оба проекта можно поднять одной командой из этой папки. Нужны запущенный
Docker Desktop / Docker daemon и GNU Make в `PATH` (`make --version`).
На Windows без GNU Make используйте команды `docker compose` напрямую.

```bash
cd C:\OSPanel\home\afisha-vdnh
make up
```

- Backend: http://localhost:8000
- Frontend: http://localhost:8080

`make up` создаёт `.env.docker` из `.env.docker.example` (если файла нет),
собирает образы и запускает контейнеры. Backend при старте выполняет
`migrate --force`, а при `SEED_ON_START=true` — `db:seed` **один раз** на
volume: после успешного сидинга создаётся маркер `storage/app/.seeded`,
поэтому перезапуск контейнера не сбрасывает пароль администратора и не
пересчитывает даты событий. Повторный сидинг — `make seed` (или удаление
volume через `make clean`).

Frontend — отдельный репозиторий. По умолчанию Makefile ищет его рядом:

```text
C:\OSPanel\home\afisha-vdnh
C:\OSPanel\home\afisha-vdnh-frontend
```

Если папка называется иначе, передайте путь:

```bash
make up FRONTEND_DIR=C:\path\to\afisha-vdnh-frontend
```

Полезные команды:

```bash
make config          # проверить итоговый Compose-конфиг
make build           # пересобрать образы
make logs            # логи
make ps              # статус
make migrate         # миграции
make seed            # сидинг
make shell-backend   # shell в контейнере backend
make down            # остановить
make clean           # остановить и удалить volume с SQLite
```

Если Docker Hub недоступен, можно подставить образы из внутреннего registry
через build args:

```bash
PHP_IMAGE=registry.example/php:8.3-apache \
COMPOSER_IMAGE=registry.example/composer:2 \
NODE_IMAGE=registry.example/node:22-alpine \
NGINX_IMAGE=registry.example/nginx:1.27-alpine \
NPM_REGISTRY=https://registry.example/npm/ \
make build
```

Если Docker-сеть не может стабильно достучаться до `registry.npmjs.org`,
для сборки frontend можно использовать публичное зеркало:

```bash
NPM_REGISTRY=https://registry.npmmirror.com make up
```

Docker-схема:

- `backend` — PHP 8.3 + Apache, Laravel 13, SQLite в named volume
  `backend-storage` (`storage/app/database.sqlite`); зависимости ставятся
  в отдельной build-стадии, в runtime остаётся только `vendor`;
- `frontend` — multi-stage Node 22 → nginx, статика Vite, gzip и proxy `/api/`
  на `backend:80`;
- браузер работает с `/api` на `localhost:8080`, поэтому CORS не нужен;
- frontend ждёт healthcheck backend, поэтому не отдаёт 502 во время миграций.

Перед деплоем смените `APP_KEY`, `ADMIN_PASSWORD` и `APP_DEBUG` в
`.env.docker`.

## Публикация на GitHub

```bash
git init
git add .
git commit -m "VDNH events poster backend: API, Orchid CMS, seeders, OpenAPI"
git branch -M main
git remote add origin git@github.com:<username>/afisha-vdnh.git
git push -u origin main
```

Перед публикацией убедитесь, что `.env` не попал в репозиторий (он в `.gitignore`), а пароль администратора из `.env.example` изменён на боевом окружении.

## Лицензия

MIT.


