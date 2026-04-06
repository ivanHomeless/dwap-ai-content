# План реализации DWAP AI Content — WordPress-плагин

## Контекст

Бесплатный WordPress-плагин для автогенерации SEO-статей с помощью AI. Генерирует текст + изображение по промпту, публикует по расписанию. Лид-магнит с upsell на кастомизацию. Нужен Docker-окружение для разработки, OOP-архитектура по стандартам WordPress, чистая установка/удаление.

## Стек

- PHP 8.2+, WordPress 5.0+ (рекомендуется 6.0+)
- Composer: `openai-php/client` (OpenAI-совместимые провайдеры), PSR-4 autoload, WPCS для линтинга
- HTTP для Pixazo: `wp_remote_post()` (нестандартный API)
- Docker: WordPress + MySQL 8.0 + phpMyAdmin

## Структура репозитория

```
/
├── docker-compose.yml
├── .env.example
├── .gitignore
├── CLAUDE.md
├── docs/
│   ├── task.md
│   └── implementation-plan.md
└── plugin/                          # ← исходники плагина
    ├── dwap-ai-content.php          # Главный файл (точка входа)
    ├── uninstall.php                # Очистка при удалении
    ├── composer.json
    ├── readme.txt                   # WordPress readme
    ├── includes/
    │   ├── Plugin.php               # Главный класс-оркестратор
    │   ├── Activator.php            # Создание таблиц, дефолтные опции
    │   ├── Deactivator.php          # Очистка cron
    │   ├── I18n.php                 # Интернационализация
    │   ├── Admin.php                # Регистрация меню, страниц, settings
    │   ├── Generator.php            # Логика генерации статьи (текст + картинка)
    │   ├── Scheduler.php            # WP Cron интеграция
    │   ├── Prompt_Manager.php       # CRUD для промпт-шаблонов (БД)
    │   ├── Logger.php               # Логирование генераций (БД)
    │   └── Providers/
    │       ├── Text_Provider_Interface.php
    │       ├── Image_Provider_Interface.php
    │       ├── OpenAI_Compatible_Text.php    # Базовый: OpenRouter, Polza, Custom
    │       ├── OpenAI_Compatible_Image.php   # Базовый: Polza, Custom
    │       ├── Pixazo_Image.php              # Отдельный клиент (wp_remote_post)
    │       └── Provider_Factory.php          # Фабрика провайдеров
    ├── admin/
    │   ├── views/
    │   │   ├── dashboard.php
    │   │   ├── text-settings.php
    │   │   ├── image-settings.php
    │   │   ├── prompts.php
    │   │   ├── prompt-edit.php
    │   │   ├── schedule.php
    │   │   └── log.php
    │   ├── css/
    │   │   └── admin.css
    │   └── js/
    │       └── admin.js             # AJAX: генерация, загрузка моделей
    └── languages/
        └── dwap-ai-content-ru_RU.po
```

## Провайдеры

### Текст (OpenAI-совместимые через `openai-php/client`)
| Провайдер | Base URL | Авторизация | Особенности |
|-----------|----------|-------------|-------------|
| OpenRouter | `https://openrouter.ai/api/v1` | Bearer token | Загрузка списка бесплатных моделей через API |
| Polza.ai | `https://polza.ai/api/v1` | Bearer token | — |
| Custom | Задаёт пользователь | Bearer token | Любой OpenAI-совместимый |

### Изображения
| Провайдер | Base URL | Авторизация | Формат API |
|-----------|----------|-------------|------------|
| Pixazo (бесплатные) | `https://gateway.pixazo.ai/...` | `Ocp-Apim-Subscription-Key` | Свой (wp_remote_post) |
| Polza.ai | `https://polza.ai/api/v1` | Bearer token | OpenAI /v1/images/generations |
| Custom | Задаёт пользователь | Bearer token | OpenAI-совместимый |

### Pixazo бесплатные модели
- Flux Schnell — `gateway.pixazo.ai/flux-dev/v1/dev/textToImage`
- Stable Diffusion — отдельный эндпоинт
- SDXL — отдельный эндпоинт

## Схема БД

### `{prefix}dwap_prompts`
```sql
CREATE TABLE {prefix}dwap_prompts (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    name varchar(255) NOT NULL,
    system_prompt text NOT NULL,
    article_prompt_template text NOT NULL,       -- шаблон с переменными {topic}, {keywords}, {language}
    image_prompt_template text NOT NULL,          -- шаблон для генерации промпта картинки из статьи
    image_prompt_simplify tinyint(1) DEFAULT 1,   -- упрощать промпт для бесплатных моделей
    settings longtext DEFAULT NULL,               -- JSON: max_tokens, temperature, и т.д.
    is_default tinyint(1) DEFAULT 0,
    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
);
```

### `{prefix}dwap_generation_log`
```sql
CREATE TABLE {prefix}dwap_generation_log (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    prompt_id bigint(20) unsigned DEFAULT NULL,
    post_id bigint(20) unsigned DEFAULT NULL,
    status varchar(20) NOT NULL DEFAULT 'pending',  -- pending, generating, success, failed
    text_provider varchar(50) DEFAULT NULL,
    text_model varchar(100) DEFAULT NULL,
    image_provider varchar(50) DEFAULT NULL,
    image_model varchar(100) DEFAULT NULL,
    tokens_used int(11) DEFAULT 0,
    error_message text DEFAULT NULL,
    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at datetime DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_status (status),
    KEY idx_post_id (post_id)
);
```

## WP Options (wp_options)

Ключ: `dwap_options` — массив:
```php
[
    // Текст
    'text_provider'      => 'openrouter',  // openrouter | polza | custom
    'text_api_key'       => '',
    'text_custom_url'    => '',
    'text_model'         => '',
    // Изображения
    'image_provider'     => 'pixazo',      // pixazo | polza | custom
    'image_api_key'      => '',
    'image_custom_url'   => '',
    'image_model'        => 'flux-schnell',
    // Расписание
    'schedule_enabled'   => 0,
    'schedule_frequency' => 'daily',       // hourly | twicedaily | daily | weekly
    'schedule_count'     => 1,             // сколько статей за раз
    'schedule_prompt_id' => 0,             // какой промпт-шаблон использовать
    'publish_status'     => 'draft',       // draft | publish
]
```

## Поток генерации статьи

1. Триггер (кнопка в админке / WP Cron)
2. Выбрать промпт-шаблон → подставить переменные
3. Отправить запрос на текстовый провайдер (chat/completions)
4. Получить статью (заголовок + HTML-тело)
5. На основе статьи сгенерировать промпт для картинки (отдельный запрос к текстовому AI, если `image_prompt_simplify` — упростить)
6. Отправить промпт на провайдер изображений
7. Скачать картинку → загрузить в WP Media Library
8. Создать WP-пост (заголовок, контент, featured image)
9. Установить статус поста (draft/publish)
10. Записать лог в `dwap_generation_log`

## Этапы реализации

### Этап 1: Docker-окружение
- `docker-compose.yml` (wordpress, mysql 8.0, phpmyadmin)
- `.env.example` с переменными (DB credentials, порты)
- Volume: `./plugin` → `/var/www/html/wp-content/plugins/dwap-ai-content`
- Порты: WP 8080, phpMyAdmin 8081
- Проверка: WP запускается, папка плагина видна

### Этап 2: Скелет плагина
- `plugin/dwap-ai-content.php` — заголовок, константы, автозагрузка
- `plugin/composer.json` — PSR-4 autoload (`DWAP\\` → `includes/`), `openai-php/client`
- `composer install`
- Классы: `Plugin`, `Activator`, `Deactivator`, `I18n`
- Создание таблиц при активации (dbDelta)
- Дефолтные опции и промпт-шаблон при активации
- `uninstall.php` — удаление таблиц, опций, cron
- Регистрация меню в админке (пустые страницы)
- Проверка: плагин активируется, таблицы создаются, меню видно

### Этап 3: Админка — настройки и UI
- Страница текстовых настроек (провайдер, API-ключ, модель)
- Страница настроек изображений (провайдер, API-ключ, модель)
- Страница управления промптами (список + редактирование)
- Страница расписания
- Дашборд (обзор, последние генерации, кнопка "Сгенерировать")
- Страница логов генераций (WP_List_Table)
- `admin.css` — стили админки
- `admin.js` — AJAX (загрузка списка моделей, кнопка генерации)
- Проверка: все страницы открываются, настройки сохраняются

### Этап 4: Система провайдеров
- `Text_Provider_Interface` — `generate(string $system_prompt, string $user_prompt): array`
- `Image_Provider_Interface` — `generate(string $prompt, array $params): array`
- `OpenAI_Compatible_Text` — базовый через `openai-php/client` с кастомным base URL
- Наследники: OpenRouter (+ метод `fetch_models()`), Polza, Custom
- `OpenAI_Compatible_Image` — через `openai-php/client` images endpoint
- `Pixazo_Image` — через `wp_remote_post()` (свой формат)
- `Provider_Factory` — создаёт провайдер по типу из настроек
- Проверка: тестовый запрос к каждому провайдеру через UI

### Этап 5: Движок генерации
- `Generator` — оркестрация полного цикла (текст → промпт картинки → картинка → пост)
- `Prompt_Manager` — подстановка переменных в шаблон
- Загрузка изображения в Media Library (`media_sideload_image` или `wp_insert_attachment`)
- Создание WP-поста (`wp_insert_post`)
- `Logger` — запись в `dwap_generation_log`
- AJAX-эндпоинт для ручной генерации с прогрессом
- Проверка: генерация статьи по кнопке, пост создаётся, картинка прикрепляется

### Этап 6: Планировщик
- `Scheduler` — регистрация/удаление WP Cron события
- Хук `dwap_scheduled_generation` → вызов Generator
- Настройка частоты и количества в админке
- Проверка: cron срабатывает (можно через WP-CLI: `wp cron event run`)

### Этап 7: Полировка и релиз
- i18n: русский перевод (`.po` / `.mo`)
- Обработка ошибок, admin notices
- `readme.txt` (WordPress стандарт)
- `README.md` (GitHub)
- Скрипт сборки: `build.sh` → zip-архив для установки
- Финальное тестирование всех провайдеров

## Верификация

1. `docker-compose up -d` → WordPress доступен на :8080
2. Активировать плагин → таблицы созданы, меню появилось
3. Настроить текстовый провайдер (OpenRouter free) → выбрать модель из списка
4. Настроить Pixazo (бесплатный Flux Schnell) → ввести ключ
5. Создать промпт-шаблон
6. Нажать "Сгенерировать" → статья с картинкой создаётся как черновик
7. Включить расписание → через интервал автоматически генерируется
8. Деактивировать плагин → cron очищен
9. Удалить плагин → таблицы и опции удалены
10. `build.sh` → zip работает, установка на чистый WP
