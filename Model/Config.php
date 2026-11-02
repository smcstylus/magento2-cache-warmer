<?php
/**
 * SMCstylus_CacheWarmer – Configuration.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cache-warmer
 */
declare(strict_types=1);

namespace SMCstylus\CacheWarmer\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

class Config
{
    private const PATH = 'smc_cache_warmer/';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . 'general/enabled');
    }

    public function nightly(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . 'general/nightly');
    }

    public function warmOnFlush(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . 'general/warm_on_flush');
    }

    public function verifySsl(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . 'general/verify_ssl');
    }

    public function pauseMs(): int
    {
        return max(0, (int) $this->scopeConfig->getValue(self::PATH . 'pace/pause_ms'));
    }

    public function budgetSeconds(): int
    {
        return max(10, (int) $this->scopeConfig->getValue(self::PATH . 'pace/budget_seconds'));
    }

    public function maxLoad(): float
    {
        return (float) $this->scopeConfig->getValue(self::PATH . 'pace/max_load');
    }

    public function timeoutSeconds(): int
    {
        return max(5, (int) $this->scopeConfig->getValue(self::PATH . 'pace/timeout_seconds'));
    }
}
