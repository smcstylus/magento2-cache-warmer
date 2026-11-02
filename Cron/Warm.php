<?php
/**
 * SMCstylus_CacheWarmer – Warm job.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cache-warmer
 */
declare(strict_types=1);

namespace SMCstylus\CacheWarmer\Cron;

use SMCstylus\CacheWarmer\Model\Warmer;

class Warm
{
    public function __construct(private readonly Warmer $warmer)
    {
    }

    public function execute(): void
    {
        $this->warmer->run('cron');
    }
}
