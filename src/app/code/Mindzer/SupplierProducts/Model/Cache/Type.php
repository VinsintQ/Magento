<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model\Cache;

use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\Frontend\Decorator\TagScope;

/**
 * "Supplier Products" cache type, listed under System > Cache Management so it can be
 * flushed on its own without touching the rest of the cache.
 */
class Type extends TagScope
{
    public const TYPE_IDENTIFIER = 'mindzer_supplier_products';
    public const CACHE_TAG = 'MINDZER_SUPPLIER_PRODUCTS';

    public function __construct(FrontendPool $cacheFrontendPool)
    {
        parent::__construct($cacheFrontendPool->get(self::TYPE_IDENTIFIER), self::CACHE_TAG);
    }
}
