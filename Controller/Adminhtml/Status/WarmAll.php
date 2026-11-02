<?php
/**
 * SMCstylus_CacheWarmer – Warm all button.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cache-warmer
 */
declare(strict_types=1);

namespace SMCstylus\CacheWarmer\Controller\Adminhtml\Status;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use SMCstylus\CacheWarmer\Model\Collector;
use SMCstylus\CacheWarmer\Model\Config;

class WarmAll extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_CacheWarmer::warm';

    public function __construct(Context $context, private readonly Collector $collector, private readonly Config $config)
    {
        parent::__construct($context);
    }

    public function execute()
    {
        if (!$this->config->isEnabled()) {
            $this->messageManager->addErrorMessage(__('Cache Warmer is switched off.'));
        } else {
            try {
                $n = $this->collector->collect();
                $this->messageManager->addSuccessMessage(__('%1 pages are queued. The next cron run (within five minutes) starts warming them, the most visited first.', $n));
            } catch (\Throwable $e) {
                $this->messageManager->addErrorMessage(__('The page list could not be built: %1', $e->getMessage()));
            }
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
