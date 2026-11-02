<?php
/**
 * SMCstylus_CacheWarmer – Status block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cache-warmer
 */
declare(strict_types=1);

namespace SMCstylus\CacheWarmer\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\App\ResourceConnection;
use SMCstylus\CacheWarmer\Model\Config;

class Status extends Template
{
    public function __construct(
        Context $context,
        private readonly ResourceConnection $resource,
        private readonly Config $config,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    public function getWarmAllUrl(): string
    {
        return $this->getUrl('smccachewarmer/status/warmAll');
    }

    /**
     * @return array{total:int,pending:int,warmed:int,failed:int,hit:int,avg_ms:int,last:?string}
     */
    public function getTotals(): array
    {
        $db = $this->resource->getConnection();
        $r = $db->fetchRow(
            $db->select()->from($this->resource->getTableName('smcstylus_cachewarmer_page'), [
                'total' => 'COUNT(*)',
                'pending' => "SUM(status = 'pending')",
                'warmed' => "SUM(status = 'warmed')",
                'failed' => "SUM(status = 'failed')",
                'hit' => "SUM(status = 'warmed' AND is_hit = 1)",
                'avg_ms' => "AVG(IF(status = 'warmed', response_ms, NULL))",
                'last' => 'MAX(warmed_at)',
            ])
        ) ?: [];
        return [
            'total' => (int) ($r['total'] ?? 0), 'pending' => (int) ($r['pending'] ?? 0), 'warmed' => (int) ($r['warmed'] ?? 0),
            'failed' => (int) ($r['failed'] ?? 0), 'hit' => (int) ($r['hit'] ?? 0), 'avg_ms' => (int) ($r['avg_ms'] ?? 0),
            'last' => $r['last'] ?? null,
        ];
    }

    /**
     * @return array[]
     */
    public function getFailed(): array
    {
        $db = $this->resource->getConnection();
        return $db->fetchAll(
            $db->select()->from($this->resource->getTableName('smcstylus_cachewarmer_page'), ['url', 'http_code'])
                ->where('status = ?', 'failed')->order('priority DESC')->limit(15)
        );
    }

    /**
     * @return array[]
     */
    public function getRuns(): array
    {
        $db = $this->resource->getConnection();
        return $db->fetchAll(
            $db->select()->from($this->resource->getTableName('smcstylus_cachewarmer_run'))->order('run_id DESC')->limit(10)
        );
    }
}
