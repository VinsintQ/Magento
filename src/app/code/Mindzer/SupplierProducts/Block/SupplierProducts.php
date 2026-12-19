<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Block;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Mindzer\SupplierProducts\Model\PageCacheIdentity;

/**
 * Plain template block whose only job is to tag the full-page cache entry,
 * so product pages are refreshed when the supplier list changes.
 * All presentation logic lives in the view model.
 */
class SupplierProducts extends Template implements IdentityInterface
{
    public function getIdentities(): array
    {
        return [PageCacheIdentity::TAG];
    }
}
