# Laminas RSS 2.0

OgraFi uses Laminas Feed Writer automatically when `laminas/laminas-feed` is installed. Existing feeds remain available through the legacy renderer when the package is absent or fails. Existing URLs, RSS settings, public content filters, permalink GUIDs, full content/excerpt, and Media RSS metadata are retained.

## Install

The Composer lockfile must be resolved with Composer on a PHP-capable environment with Packagist access. No manually fabricated lockfile is supplied.

```bash
php -v
composer require "laminas/laminas-feed:^2.26.3" --no-interaction
php artisan optimize:clear
php artisan test --filter=LaminasRssWriterTest
composer show laminas/laminas-feed
```

Composer selects a PHP-compatible release. 2.27.0 requires PHP 8.3 or newer; 2.26.3 supports PHP 8.2. Commit the generated composer.json and composer.lock together after testing, for reproducible future deployments. Run Composer with the deployment account, not root. PHP DOM, libxml and filter extensions are required.

Check /rss, /feed/latest.xml, /feed/authors/{username}.xml, /feed/channels/{slug}.xml, /feed/tags/{slug}.xml. Verify RSS item authors, categories, images and HTTP conditional requests. If the fallback is used because of a writer exception, Laravel logs a warning without content or personal data.

Official docs: https://docs.laminas.dev/laminas-feed/writer/
