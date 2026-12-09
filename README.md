<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# Cache Warmer

**A page cache warmer for Magento 2: every night and after every full cache flush it asks the shop for its pages, the most visited first, so visitors find them already in the cache.**

[![Magento](https://img.shields.io/badge/Magento-2.4.6%20–%202.4.6--p15%20tested-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.4-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)

[Why](#why) · [What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Configuration](#configuration)

<br>

<a href="media/readme/status.png"><img src="media/readme/status.png" alt="The Cache Warmer Status page: pages warmed, waiting and failed, the Warm all cache button, the last runs and the pages that failed (demo data)" width="900"></a>

<sub>Status: how much of the list is warmed, the last runs and the pages that answered with an error (demo data).</sub>

</div>

---

## Why

After the page cache is flushed (a deploy, a configuration change, "Flush Magento Cache"), every
page is built again by the first visitor who opens it, and that visitor waits. Opening every page
by hand to fill the cache does not scale. Cache Warmer does it by itself, slowly enough that the
shop stays fast while it works.

## What it does

- **Builds the page list** from what the shop serves today: the home page of every active store
  view, categories, CMS pages and products from Magento's URL rewrites, and with
  [SMCstylus Blog](https://github.com/smcstylus/magento2-blog-on-steroids) the blog home, its
  categories and its published posts.
- **Ranks it:** home pages, categories, CMS and blog pages, then products; inside a group the pages
  most viewed in the last 30 days first, when [SMCstylus Dashboard](https://github.com/smcstylus/magento2-dashboard)
  has fetched Google Analytics 4 data.
- **Warms** through cron every five minutes, ten pages at a time, with a pause between pages, a time
  budget per run and a stop when the server load is too high. One run at a time.
- **Three switches:** the whole module, the nightly warm-up (04:00, the list is rebuilt) and the
  warm-up after a full cache flush (also `bin/magento cache:flush`). A tag purge, such as one saved
  product, starts nothing.
- **Status page** with the totals, the last runs, the failed pages and a **Warm all cache** button.
- **Command:** `bin/magento smcstylus:cache:warm [--collect] [--seconds=N]`.

Filter combinations and search results are not warmed: there are thousands of them and few are visited.

**Help**

<a href="media/readme/help.png"><img src="media/readme/help.png" alt="The Help page in the admin: what the module does, every setting, which pages are warmed in which order, the Status page and the command line" width="900"></a>

<sub>The full guide is in the admin: SMCstylus Tools → Cache Warmer → Help.</sub>

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 or later (tested up to 2.4.6-p15)
- PHP 8.1 – 8.4 (tested on 8.1) with the curl extension
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.14.0 or later
- Magento cron running
- The server must reach its own storefront addresses over HTTPS
- Optional: SMCstylus Blog (blog pages), SMCstylus Dashboard with Google Analytics 4 (ranking by views)

## Install

```bash
composer require smcstylus/module-cache-warmer
bin/magento module:enable SMCstylus_CacheWarmer
bin/magento setup:upgrade
bin/magento setup:di:compile   # production mode
bin/magento cache:flush
```

**First run:** the page list is built the first night, or at once with **Warm all cache** on the
Status page or `bin/magento smcstylus:cache:warm --collect`. Nothing else has to be set.

**Update:** `composer update smcstylus/module-cache-warmer`, then `bin/magento setup:upgrade`,
`setup:di:compile` (production mode) and `cache:flush`.

## Configuration

**Stores → Configuration → SMCstylus → Cache Warmer**

<a href="media/readme/settings.png"><img src="media/readme/settings.png" alt="The Cache Warmer settings: the three switches, SSL check and the pace of the warm-up" width="842"></a>

<sub>Three switches, all on after installation, and the pace that keeps the shop fast.</sub>

| Setting | Default |
| --- | --- |
| Enabled | Yes |
| Warm Every Night | Yes |
| Warm After a Full Cache Flush | Yes |
| Verify SSL Certificate | Yes (turn off only on a test site with a self-signed certificate) |
| Pause Between Pages (ms) | 500 |
| Time Per Run (seconds) | 240 |
| Stop When Server Load Is Above | 4 (one-minute load average, 0 never stops) |
| Wait For a Page (seconds) | 30 |

## How a hit is told

A page counts as already in the cache when the answer says so (`Age` above 0 or two ids in
`X-Varnish`) or, when the cache hides those headers, when it came back in under 300 ms.

## What it does not do

It does not flush or purge any cache, does not follow redirects, does not warm per customer group
or currency, and does not warm filter combinations or search results.

## Uninstall

```bash
bin/magento module:disable SMCstylus_CacheWarmer
composer remove smcstylus/module-cache-warmer
bin/magento setup:upgrade
```

Left behind: the tables `smcstylus_cachewarmer_page` and `smcstylus_cachewarmer_run` and the
settings under `smc_cache_warmer/*`.

## Where things are

- **SMCstylus Tools → Cache Warmer** — Status, Configuration, Help, About
- **Stores → Configuration → SMCstylus → Cache Warmer**
- Cron jobs: `smcstylus_cachewarmer_warm` (every 5 minutes), `smcstylus_cachewarmer_collect` (04:00)

## Links

- Repository: <https://github.com/smcstylus/magento2-cache-warmer>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-cache-warmer/issues>
- Packagist: <https://packagist.org/packages/smcstylus/module-cache-warmer>

## License

MIT. See [LICENSE](LICENSE).

© Mihai-Călin SIMION · smcstylus@gmail.com · [www.smcstylus.com](https://www.smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
