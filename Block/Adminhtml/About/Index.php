<?php
/**
 * SMCstylus_CacheWarmer – About block.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cache-warmer
 */
declare(strict_types=1);

namespace SMCstylus\CacheWarmer\Block\Adminhtml\About;

use SMCstylus\MainCore\Block\Adminhtml\AbstractAbout;

class Index extends AbstractAbout
{
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_CacheWarmer';
    }

    public function getIconClass(): string
    {
        return 'ri-fire-line';
    }

    public function getHelpUrl(): ?string
    {
        return $this->getUrl('smccachewarmer/help/index');
    }
}
