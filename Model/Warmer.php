<?php
/**
 * SMCstylus_CacheWarmer – Page warmer.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cache-warmer
 */
declare(strict_types=1);

namespace SMCstylus\CacheWarmer\Model;

use Magento\Framework\App\ResourceConnection;
use SMCstylus\MainCore\Model\Job\BoundedRun;
use SMCstylus\MainCore\Model\Job\RunSummary;

/**
 * Asks the shop for the queued pages, highest priority first, the way a browser does, so the cache in
 * front of it (Varnish) is filled with what visitors get. Stops at the time budget or when the server
 * load is above the limit; a failing page never stops the batch.
 */
class Warmer
{
    private const LOCK = 'smcstylus_cachewarmer';
    private const BATCH = 10;
    // ponytail: some VCLs hide Age and X-Varnish, so a fast answer stands for a hit; a CDN-level cache would need its own header
    private const HIT_BELOW_MS = 300;

    /** pages of the current run that answered with an error or not at all */
    private int $pagesFailed = 0;

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly Config $config,
        private readonly BoundedRun $boundedRun
    ) {
    }

    public function run(string $by, ?int $budget = null): ?RunSummary
    {
        if (!$this->config->isEnabled()) {
            return null;
        }
        $this->pagesFailed = 0;
        $summary = $this->boundedRun->execute(
            self::LOCK,
            $budget ?? $this->config->budgetSeconds(),
            fn (): array => $this->claim(),
            function (array $row): void {
                $this->warm($row);
                usleep($this->config->pauseMs() * 1000);
            },
            fn (): bool => $this->loadIsOk(),
            fn (array $row, \Throwable $e) => $this->markFailed($row, null, null),
            'smcstylus_cachewarmer_warm'
        );
        if ($summary->claimed > 0) {
            $db = $this->resource->getConnection();
            $db->insert($this->resource->getTableName('smcstylus_cachewarmer_run'), [
                'trigger_by' => $by,
                'pages' => $summary->processed - $this->pagesFailed,
                'failed' => $summary->failed + $this->pagesFailed,
                'stopped_by' => $summary->stoppedBy,
                'seconds' => round($summary->seconds, 3),
            ]);
            $db->delete($this->resource->getTableName('smcstylus_cachewarmer_run'), ['created_at < ?' => gmdate('Y-m-d H:i:s', time() - 30 * 86400)]);
        }
        return $summary;
    }

    private function claim(): array
    {
        $db = $this->resource->getConnection();
        return $db->fetchAll(
            $db->select()->from($this->resource->getTableName('smcstylus_cachewarmer_page'))
                ->where('status = ?', 'pending')->order('priority DESC')->limit(self::BATCH)
        );
    }

    private function loadIsOk(): bool
    {
        $max = $this->config->maxLoad();
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;
        return $max <= 0 || !$load || $load[0] <= $max;
    }

    private function warm(array $row): void
    {
        $ch = curl_init($row['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $this->config->timeoutSeconds(),
            CURLOPT_SSL_VERIFYPEER => $this->config->verifySsl(),
            CURLOPT_SSL_VERIFYHOST => $this->config->verifySsl() ? 2 : 0,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; SMCstylusCacheWarmer/1.0; +https://smcstylus.com)',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml', 'Accept-Encoding: gzip, deflate, br'],
        ]);
        $response = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $ms = (int) round(curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000);
        $headers = is_string($response) ? substr($response, 0, (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE)) : '';
        curl_close($ch);

        if ($code !== 200) {
            $this->pagesFailed++;
            $this->markFailed($row, $code ?: null, $ms);
            return;
        }
        $hit = preg_match('/^Age:\s*[1-9]/mi', $headers) || preg_match('/^X-Varnish:\s*\d+\s+\d+/mi', $headers) || $ms < self::HIT_BELOW_MS;
        $this->resource->getConnection()->update(
            $this->resource->getTableName('smcstylus_cachewarmer_page'),
            ['status' => 'warmed', 'http_code' => $code, 'response_ms' => $ms, 'is_hit' => $hit ? 1 : 0, 'attempts' => (int) $row['attempts'] + 1, 'warmed_at' => gmdate('Y-m-d H:i:s')],
            ['page_id = ?' => (int) $row['page_id']]
        );
    }

    private function markFailed(array $row, ?int $code, ?int $ms): void
    {
        $this->resource->getConnection()->update(
            $this->resource->getTableName('smcstylus_cachewarmer_page'),
            ['status' => 'failed', 'http_code' => $code, 'response_ms' => $ms, 'attempts' => (int) $row['attempts'] + 1, 'warmed_at' => gmdate('Y-m-d H:i:s')],
            ['page_id = ?' => (int) $row['page_id']]
        );
    }
}
