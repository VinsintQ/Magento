<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Reads the Gift Message Plus settings from Stores > Configuration > Mindzer.
 */
class Config
{
    public const XML_PATH_ENABLED = 'mindzer_giftmessage/general/enabled';
    public const XML_PATH_WRAP_FEE = 'mindzer_giftmessage/general/wrap_fee';
    public const MAX_MESSAGE_LENGTH = 200;

    public $scopeConfig;

    public function __construct(
        ScopeConfigInterface $scopeConfig
    ) {
        $this->scopeConfig = $scopeConfig;
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }

    public function getWrapFee(?int $storeId = null): float
    {
        return (float) $this->scopeConfig->getValue(self::XML_PATH_WRAP_FEE);
    }
}
