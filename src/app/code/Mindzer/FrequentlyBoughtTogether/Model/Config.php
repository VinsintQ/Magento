<?php

declare(strict_types=1);

namespace Mindzer\FrequentlyBoughtTogether\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const XML_PATH_ENABLED = 'catalog/mindzer_fbt/enabled';
    public const XML_PATH_MAX_ITEMS = 'catalog/mindzer_fbt/max_items';

    /** The brief asks for "up to 3", so the admin value is clamped to 1..3. */
    public const HARD_LIMIT = 3;

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE);
    }

    public function getMaxItems(): int
    {
        $value = (int) $this->scopeConfig->getValue(self::XML_PATH_MAX_ITEMS, ScopeInterface::SCOPE_STORE);

        return max(1, min(self::HARD_LIMIT, $value ?: self::HARD_LIMIT));
    }
}
