<?php
/**
 * SMCstylus_CacheWarmer – Help block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cache-warmer
 */
declare(strict_types=1);

namespace SMCstylus\CacheWarmer\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
{
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_CacheWarmer';
    }

    public function getIconClass(): string
    {
        return 'ri-fire-line';
    }

    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_cache_warmer']);
    }

    public function getAboutUrl(): ?string
    {
        return $this->getUrl('smccachewarmer/about/index');
    }

    public function getDocSections(): array
    {
        return [
            [
                'id' => 'overview',
                'title' => (string)__('1. What it does'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('After the page cache is flushed, the first visitor of every page waits while Magento builds it. Cache Warmer asks the shop for its pages by itself, the way a browser does, so the cache in front of Magento (Varnish or the built-in full page cache) is full again before visitors come.')],
                    ['type' => 'p', 'text' => (string)__('It warms every night, after every full cache flush and when you press "Warm all cache". It goes slowly on purpose, so the shop stays fast while it works.')],
                ],
            ],
            [
                'id' => 'switches',
                'title' => (string)__('2. Settings'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Stores > Configuration > SMCstylus > Cache Warmer. All switches are on after installation.')],
                    ['type' => 'table', 'head' => [(string)__('Setting'), (string)__('What it does')], 'rows' => [
                        [(string)__('Enabled'), (string)__('Master switch. Off: nothing is warmed, not by the schedule, not after a flush, not by the button.')],
                        [(string)__('Warm Every Night'), (string)__('At 04:00 the page list is rebuilt and every page is warmed again.')],
                        [(string)__('Warm After a Full Cache Flush'), (string)__('When the whole page cache is flushed, every page is queued again. Flushing one product or category does not start anything.')],
                        [(string)__('Verify SSL Certificate'), (string)__('Turn off only on a local or test site with a self-signed certificate.')],
                        [(string)__('Pause Between Pages (ms)'), (string)__('Wait after each page. Default 500.')],
                        [(string)__('Time Per Run (seconds)'), (string)__('A run is started every five minutes by cron and stops after this long; the rest waits for the next run.')],
                        [(string)__('Stop When Server Load Is Above'), (string)__('One-minute load average. 0 never stops.')],
                        [(string)__('Wait For a Page (seconds)'), (string)__('A page that takes longer counts as failed.')],
                    ]],
                ],
            ],
            [
                'id' => 'pages',
                'title' => (string)__('3. Which pages, in which order'),
                'blocks' => [
                    ['type' => 'ul', 'items' => [
                        (string)__('The home page of every active store view.'),
                        (string)__('Categories, CMS pages and products: their addresses from Magento\'s URL rewrites, so the list is always the current one.'),
                        (string)__('With SMCstylus Blog: the blog home, its categories and its published posts.'),
                    ]],
                    ['type' => 'p', 'text' => (string)__('Order: home pages, categories, CMS and blog pages, then products. Inside each group the pages most viewed in the last 30 days come first, when SMCstylus Dashboard has fetched Google Analytics 4 data.')],
                    ['type' => 'note', 'text' => (string)__('Filter combinations and search results are not warmed: there are thousands of them and few are visited.')],
                ],
            ],
            [
                'id' => 'status',
                'title' => (string)__('4. Status page'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('SMCstylus Tools > Cache Warmer > Status shows how many pages are warmed, waiting or failed, the last runs and the failed pages.')],
                    ['type' => 'p', 'text' => (string)__('"Warm all cache" rebuilds the list and queues every page; the next cron run, within five minutes, starts warming them.')],
                    ['type' => 'table', 'head' => [(string)__('Answer'), (string)__('Meaning')], 'rows' => [
                        ['404', (string)__('The address no longer exists, usually a disabled product or category whose URL rewrite is still there.')],
                        ['301 / 302', (string)__('The address redirects, for example a store view that sends visitors elsewhere. Redirects are not followed.')],
                        [(string)__('no answer'), (string)__('The page took longer than the waiting time or the server could not be reached.')],
                    ]],
                    ['type' => 'p', 'text' => (string)__('A page counts as already in the cache when the answer says so (Age or X-Varnish headers) or, when those headers are hidden, when it came back in under 300 ms.')],
                ],
            ],
            [
                'id' => 'cli',
                'title' => (string)__('5. Command line'),
                'blocks' => [
                    ['type' => 'code', 'text' => 'bin/magento smcstylus:cache:warm --collect --seconds=600'],
                    ['type' => 'p', 'text' => (string)__('--collect rebuilds the list and queues every page; --seconds sets the time budget. Only one run works at a time: a second one stops at once.')],
                ],
            ],
        ];
    }
}
