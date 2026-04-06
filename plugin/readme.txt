=== DWAP AI Content ===
Contributors: dmitra
Tags: ai, content generation, seo, articles, openrouter, images
Requires at least: 5.0
Tested up to: 6.7
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI-powered SEO article generator with automatic image creation. Supports OpenRouter, Polza.ai, Pixazo and custom OpenAI-compatible providers.

== Description ==

DWAP AI Content generates complete SEO-optimized articles with featured images using AI. Configure your preferred text and image providers, create prompt templates, and generate articles manually or on a schedule.

**Text Generation Providers:**

* OpenRouter (free models available)
* Polza.ai
* Any OpenAI-compatible API

**Image Generation Providers:**

* Pixazo (free models: Flux Schnell, Stable Diffusion, SDXL)
* Polza.ai
* Any OpenAI-compatible images API

**Features:**

* OOP architecture with clean code
* Configurable prompt templates with variables
* Manual generation via admin dashboard
* Scheduled auto-generation via WP Cron
* Generation log with status tracking
* Automatic image prompt generation from article content
* Smart image prompt simplification for free models
* Publish as draft or immediately
* Full uninstall cleanup

== Installation ==

1. Upload the `dwap-ai-content` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'AI Content' in the admin menu
4. Configure your text provider (API key + model)
5. Configure your image provider (API key + model)
6. Create or edit a prompt template
7. Generate your first article from the Dashboard

== Frequently Asked Questions ==

= What API keys do I need? =

At minimum, you need an API key for a text generation provider. Image generation is optional but recommended. OpenRouter offers free models.

= Can I use my own OpenAI-compatible API? =

Yes! Select "Custom" as provider and enter your API base URL and key.

= Are the generated articles SEO-optimized? =

The default prompt template instructs the AI to write SEO-optimized content with proper headings, but results depend on the AI model used.

== About the Author ==

Created by Dmitry — fullstack & AI developer.

* Blog (Dzen): https://dzen.ru/dmitra_ai
* Telegram channel: https://t.me/dmitra_ai
* Telegram personal: https://t.me/dmitra_i
* Email: double0fork@gmail.com
* GitHub: https://github.com/ivanHomeless/

== Changelog ==

= 1.0.0 =
* Initial release
* Text generation via OpenRouter, Polza.ai, custom OpenAI-compatible
* Image generation via Pixazo, Polza.ai, custom OpenAI-compatible
* Prompt template management
* Manual and scheduled generation
* Generation logging
