<?php
/**
 * SMCstylus_CacheWarmer – Full flush hook.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cache-warmer
 */
declare(strict_types=1);

namespace SMCstylus\CacheWarmer\Plugin;

use Magento\CacheInvalidate\Model\PurgeCache;
use Magento\Framework\App\ResourceConnection;
use SMCstylus\CacheWarmer\Model\Config;

/**
 * Magento sends the pattern ".*" to Varnish when the whole page cache is flushed. That is the moment to put
 * every page back in the queue; the cron picks it up within five minutes. Tag purges (one product saved)
 * are left alone: Varnish refills those pages on the next visit.
 */
class FullFlush
{
    public function __construct(private readonly Config $config, private readonly ResourceConnection $resource)
    {
    }

    /**
     * @param bool $result
     * @param string|string[] $tags
     */
    public function afterSendPurgeRequest(PurgeCache $subject, $result, $tags)
    {
        if ($this->config->isEnabled() && $this->config->warmOnFlush() && in_array('.*', (array) $tags, true)) {
            try {
                $this->resource->getConnection()->update(
                    $this->resource->getTableName('smcstylus_cachewarmer_page'),
                    ['status' => 'pending', 'attempts' => 0, 'queued_at' => gmdate('Y-m-d H:i:s')]
                );
            } catch (\Throwable $e) {
                // a flush must never fail because of the warmer
            }
        }
        return $result;
    }
}
