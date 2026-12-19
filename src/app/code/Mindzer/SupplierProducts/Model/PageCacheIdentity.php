<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model;

use Magento\Framework\DataObject\IdentityInterface;

/**
 * Full-page-cache tag carried by every page that shows the supplier block.
 * Cleaning this tag (built-in FPC or Varnish) refreshes exactly those pages.
 */
class PageCacheIdentity implements IdentityInterface
{
    public const TAG = 'mz_supplier_products';

    public function getIdentities(): array
    {
        return [self::TAG];
    }
}
