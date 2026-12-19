<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Mindzer\SupplierProducts\Model\ProductProvider;

/**
 * Settings saved in the admin: drop cached products and the product pages that show them.
 */
class ConfigChanged implements ObserverInterface
{
    public function __construct(private readonly ProductProvider $provider)
    {
    }

    public function execute(Observer $observer): void
    {
        $this->provider->invalidate();
    }
}
