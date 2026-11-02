<?php
/**
 * SMCstylus_CacheWarmer – Page list collector.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cache-warmer
 */
declare(strict_types=1);

namespace SMCstylus\CacheWarmer\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Builds the warm list from what the shop serves today (url_rewrite, the Blog tables) and ranks it:
 * home, then categories, then CMS and blog pages, then products; inside a group by GA4 page views
 * (the Dashboard's stored report, read from its table, no class of that module is used).
 * Every collect puts the whole list back in the queue and drops pages that are gone.
 */
class Collector
{
    private const TIER = ['home' => 5, 'category' => 4, 'cms' => 3, 'blog' => 3, 'product' => 2];
    private const ENTITY = ['product' => 'product', 'category' => 'category', 'cms-page' => 'cms'];

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly StoreManagerInterface $storeManager,
        private readonly ModuleManager $moduleManager,
        private readonly ObjectManagerInterface $objectManager
    ) {
    }

    /**
     * @return int pages in the queue
     */
    public function collect(): int
    {
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName('smcstylus_cachewarmer_page');
        $started = gmdate('Y-m-d H:i:s');
        $views = $this->views();
        $rows = [];
        foreach ($this->storeManager->getStores() as $store) {
            if (!$store->getIsActive()) {
                continue;
            }
            $storeId = (int) $store->getId();
            $base = rtrim($store->getBaseUrl(UrlInterface::URL_TYPE_WEB, true), '/') . '/';
            $add = function (string $url, string $source) use (&$rows, $storeId, $views, $base): void {
                $path = '/' . ltrim(substr($url, strlen($base)), '/');
                $rows[sha1($url)] = [
                    'url_hash' => sha1($url),
                    'url' => $url,
                    'store_id' => $storeId,
                    'source' => $source,
                    'priority' => self::TIER[$source] * 1000000000 + ($views[$path] ?? 0),
                    'status' => 'pending',
                    'attempts' => 0,
                    'queued_at' => gmdate('Y-m-d H:i:s'),
                ];
            };
            $add($base, 'home');
            $select = $db->select()
                ->from($this->resource->getTableName('url_rewrite'), ['request_path', 'entity_type'])
                ->where('store_id = ?', $storeId)
                ->where('redirect_type = 0')
                ->where('entity_type IN (?)', array_keys(self::ENTITY))
                ->where("metadata IS NULL OR metadata = ''");
            foreach ($db->fetchAll($select) as $r) {
                if ($r['request_path'] !== '' && $r['request_path'] !== 'home') {
                    $add($base . ltrim($r['request_path'], '/'), self::ENTITY[$r['entity_type']]);
                }
            }
            foreach ($this->blogUrls($storeId) as $url) {
                $add($url, 'blog');
            }
        }
        foreach (array_chunk(array_values($rows), 500) as $chunk) {
            $db->insertOnDuplicate($table, $chunk, ['store_id', 'source', 'priority', 'status', 'attempts', 'queued_at']);
        }
        $db->delete($table, ['queued_at < ?' => $started]);

        return count($rows);
    }

    /**
     * @return array<string,int> page path => views in the last 30 days
     */
    private function views(): array
    {
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName('smcstylus_dashboard_external');
        if (!$db->isTableExists($table)) {
            return [];
        }
        $payload = $db->fetchOne(
            $db->select()->from($table, 'payload')->where('source = ?', 'ga4')->where('report = ?', 'pages')->where('range_key = ?', '30d')
        );
        $views = [];
        foreach ((json_decode((string) $payload, true)['rows'] ?? []) as $row) {
            $path = $row['dimensionValues'][0]['value'] ?? '';
            $views[$path] = (int) ($row['metricValues'][0]['value'] ?? 0);
        }
        return $views;
    }

    /**
     * Blog index, categories and posts of one store, written by the Blog's own URL helper.
     *
     * @return string[]
     */
    private function blogUrls(int $storeId): array
    {
        if (!$this->moduleManager->isEnabled('SMCstylus_Blog')) {
            return [];
        }
        $helper = $this->objectManager->get(\SMCstylus\Blog\Helper\Data::class);
        $db = $this->resource->getConnection();
        $urls = [$helper->getBlogUrl('', null, $storeId)];
        $onStore = static fn ($ids): bool => array_intersect(array_map('intval', explode(',', (string) $ids)), [0, $storeId]) !== [];
        $posts = $db->select()->from($this->resource->getTableName('smcstylus_blog_post'), ['url_key', 'store_ids'])
            ->where('enabled = 1')->where('trashed_at IS NULL')->where('publish_date IS NULL OR publish_date <= ?', gmdate('Y-m-d H:i:s'));
        foreach ($db->fetchAll($posts) as $r) {
            if ($onStore($r['store_ids'])) {
                $urls[] = $helper->getBlogUrl($r['url_key'], 'post', $storeId);
            }
        }
        $cats = $db->select()->from($this->resource->getTableName('smcstylus_blog_category'), ['url_key', 'store_ids'])->where('enabled = 1');
        foreach ($db->fetchAll($cats) as $r) {
            if ($onStore($r['store_ids'])) {
                $urls[] = $helper->getBlogUrl($r['url_key'], 'category', $storeId);
            }
        }
        return $urls;
    }
}
