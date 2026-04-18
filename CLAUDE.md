# DWAP AI Content — WordPress-плагин

## Описание

Бесплатный WordPress-плагин для автогенерации SEO-статей с помощью AI.
Генерирует текст + изображение по промпту, публикует по расписанию. Лид-магнит с upsell на кастомизацию.

## Бизнес-контекст

- Бизнес-карточка: `../../../business/labs/dmitra_i-wp-ai-plugin/README.md`
- Идеи: `../../../business/labs/dmitra_i-wp-ai-plugin/notes/ideas.md`
- Задачи: `../../../business/labs/dmitra_i-wp-ai-plugin/tasks/`
- План статьи для Дзен: `../../../business/content/blog/zen-wp-ai-plugin-plan.md`

## Стек

- Backend: PHP 8.2+
- Платформа: WordPress 5.0+ (рекомендуется 6.0+)
- Composer: `openai-php/client` (OpenAI-совместимые API), PSR-4 autoload
- API текст: OpenRouter, Polza.ai, Custom (OpenAI-compatible)
- API изображения: Pixazo (бесплатные модели), Polza.ai, Custom (OpenAI-compatible)
- Docker: WordPress + MySQL 8.0 + phpMyAdmin (разработка)
- Деплой: zip-архив для установки через WP-админку

## Структура проекта

```
/
├── docker-compose.yml           # Docker для разработки
├── .env.example                 # Переменные окружения
└── plugin/                      # Исходники плагина
    ├── dwap-ai-content.php      # Главный файл (точка входа)
    ├── uninstall.php            # Очистка при удалении
    ├── composer.json
    ├── readme.txt               # WordPress readme
    ├── includes/                # Классы (namespace DWAP)
    │   ├── Plugin.php           # Главный класс-оркестратор
    │   ├── Activator.php        # Создание таблиц, дефолтные опции
    │   ├── Deactivator.php      # Очистка cron
    │   ├── I18n.php             # Интернационализация
    │   ├── Admin.php            # Админка, настройки, меню
    │   ├── Generator.php        # Генерация статьи (текст + картинка)
    │   ├── Scheduler.php        # WP Cron интеграция
    │   ├── Prompt_Manager.php   # CRUD промпт-шаблонов (БД)
    │   ├── Logger.php           # Лог генераций (БД)
    │   └── Providers/           # Провайдеры AI
    │       ├── Text_Provider_Interface.php
    │       ├── Image_Provider_Interface.php
    │       ├── OpenAI_Compatible_Text.php
    │       ├── OpenAI_Compatible_Image.php
    │       ├── Pixazo_Image.php
    │       └── Provider_Factory.php
    ├── admin/                   # Ресурсы админки
    │   ├── views/               # PHP-шаблоны страниц
    │   ├── css/
    │   └── js/
    └── languages/               # Переводы (ru_RU)
```

## Команды

- Разработка: `docker-compose up -d` → WordPress на :8080, phpMyAdmin на :8081
- Composer: `cd plugin && composer install`
- Сборка: `bash build.sh` → zip-архив
- Тесты: TBD

## Функции

### Текстовая генерация
- Провайдеры: OpenRouter (бесплатные модели), Polza.ai, Custom OpenAI-compatible
- Настройка API-ключа и выбор модели (dropdown из API для OpenRouter)
- Промпт-шаблоны с переменными (тема, ключевые слова, язык)

### Генерация изображений
- Провайдеры: Pixazo (бесплатные: Flux Schnell, SD, SDXL), Polza.ai, Custom
- Автоматическая генерация промпта для картинки из текста статьи
- Упрощение промпта для бесплатных моделей

### Публикация
- Генерация по кнопке (ручной режим)
- Автогенерация по расписанию (WP Cron)
- Публикация как черновик или сразу
- Лог всех генераций

### Админка
- Дашборд, настройки текста, настройки изображений
- Управление промпт-шаблонами (CRUD)
- Настройки расписания
- Таблица логов генераций

## Соглашения

- Стиль кода: WordPress Coding Standards
- Namespace: `DWAP`
- Префикс: `dwap_` (функции, хуки, опции, таблицы БД)
- Autoload: PSR-4 через Composer
- Git: conventional commits

## База знаний

- [WordPress Plugin Development](../../../knowledge-base/web-development/wordpress/README.md) — coding standards, OOP-шаблон, Settings API, безопасность, паттерны
