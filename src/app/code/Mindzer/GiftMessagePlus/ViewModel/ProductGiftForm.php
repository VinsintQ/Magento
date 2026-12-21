<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\ViewModel;

use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mindzer\GiftMessagePlus\Model\Config;

class ProductGiftForm implements ArgumentInterface
{

    public $config;
    public $storeManager;
    public $priceCurrency;

    public function __construct(
        Config $config,
        StoreManagerInterface $storeManager,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->config = $config;
        $this->storeManager = $storeManager;
        $this->priceCurrency = $priceCurrency;
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled($this->getStoreId());
    }

    public function getMaxLength(): int
    {
        return Config::MAX_MESSAGE_LENGTH;
    }

    public function getFormattedWrapFee(): string
    {
        return (string) $this->priceCurrency->convertAndFormat(
            $this->config->getWrapFee($this->getStoreId()),
            false
        );
    }

    private function getStoreId(): int
    {
        return (int) $this->storeManager->getStore()->getId();
    }
}
