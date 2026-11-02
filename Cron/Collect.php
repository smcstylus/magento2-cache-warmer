<?php
/**
 * SMCstylus_CacheWarmer – Nightly collect job.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cache-warmer
 */
declare(strict_types=1);

namespace SMCstylus\CacheWarmer\Cron;

use SMCstylus\CacheWarmer\Model\Collector;
use SMCstylus\CacheWarmer\Model\Config;

class Collect
{
    public function __construct(private readonly Collector $collector, private readonly Config $config)
    {
    }

    public function execute(): void
    {
        if ($this->config->isEnabled() && $this->config->nightly()) {
            $this->collector->collect();
        }
    }
}
