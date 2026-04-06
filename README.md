# DWAP AI Content

WordPress plugin for AI-powered SEO article generation with automatic image creation.

## Features

- **Text Generation** via OpenRouter (free models), Polza.ai, or any OpenAI-compatible API
- **Image Generation** via Pixazo (free: Flux Schnell, SD, SDXL), Polza.ai, or any OpenAI-compatible images API
- **Prompt Templates** with customizable variables (topic, keywords, language)
- **Auto-generation** via WP Cron (hourly, daily, weekly)
- **Smart image prompts** — generates image description from article content, simplified for free models
- **Generation log** with status tracking
- **Clean install/uninstall** — creates tables on activation, removes everything on deletion

## Requirements

- PHP 8.2+
- WordPress 5.0+ (recommended 6.0+)

## Installation

### From zip

1. Download the latest release zip
2. Go to WordPress Admin > Plugins > Add New > Upload Plugin
3. Upload the zip file and activate

### For development

```bash
git clone <repo-url>
cd dwap-ai-content

# Copy environment file
cp .env.example .env

# Start Docker
docker-compose up -d

# Install composer dependencies (inside container)
docker exec -it dmitra_i-wp-ai-plugin_wordpress_1 bash -c \
  "cd /var/www/html/wp-content/plugins/dwap-ai-content && composer install --no-dev"

# WordPress is available at http://localhost:8080
# phpMyAdmin at http://localhost:8081
```

## Configuration

1. **AI Content > Text Settings** — select provider, enter API key, choose model
2. **AI Content > Image Settings** — select provider, enter API key, choose model
3. **AI Content > Prompts** — create/edit prompt templates
4. **AI Content > Schedule** — enable auto-generation, set frequency
5. **AI Content > Dashboard** — generate articles manually

## Supported Providers

### Text
| Provider | API | Free Models |
|----------|-----|-------------|
| OpenRouter | OpenAI-compatible | Yes (Gemma, Llama, etc.) |
| Polza.ai | OpenAI-compatible | No |
| Custom | OpenAI-compatible | Depends |

### Images
| Provider | API | Free Models |
|----------|-----|-------------|
| Pixazo | Custom | Yes (Flux Schnell, SD, SDXL) |
| Polza.ai | OpenAI-compatible | No |
| Custom | OpenAI-compatible | Depends |

## Build

```bash
bash build.sh
# Creates dwap-ai-content-1.0.0.zip
```

## License

GPL v2 or later
