# dmitra_i WP AI Plugin

## Описание

Бесплатный WordPress-плагин для автогенерации SEO-статей с помощью AI.
Генерирует контент по промпту, публикует по расписанию. Лид-магнит с upsell на кастомизацию.

## Бизнес-контекст

- Бизнес-карточка: `../../business/projects/dmitra_i-wp-ai-plugin.md`
- План статьи для Дзен: `../../business/content/blog/dmitra_i-wp-ai-plugin-plan.md`

## Стек

- Backend: PHP 7.4+
- Платформа: WordPress 5.0+
- API: OpenRouter, Polza.ai (OpenAI-compatible)
- Деплой: zip-архив для установки через WP-админку

## Структура проекта

- `dmitra_i-wp-ai-plugin.php` — главный файл плагина
- `includes/` — классы (API-клиент, генератор, планировщик)
- `admin/` — страница настроек в WP-админке
- `languages/` — переводы (ru_RU)
- `readme.txt` — описание для WordPress

## Команды

- Запуск: установка в WordPress
- Тесты: TBD
- Сборка: `zip -r dmitra_i-wp-ai-plugin.zip dmitra_i-wp-ai-plugin/ -x '*.git*'`

## Функции

- Настройка API-провайдера (OpenRouter / Polza.ai) и ключа
- Настройка промпта (тематика, ключевые слова, язык)
- Генерация статьи по кнопке (ручной режим)
- Автогенерация по расписанию (WP Cron)
- Публикация как черновик или сразу
- Выбор модели AI

## Соглашения

- Стиль кода: WordPress Coding Standards
- Префикс: `dwap_` (dmitra_i WP AI Plugin)
- Git: conventional commits

## База знаний

- [WordPress Plugin Development](../../../knowledge-base/web-development/wordpress/README.md) — coding standards, OOP-шаблон, Settings API, безопасность, паттерны
