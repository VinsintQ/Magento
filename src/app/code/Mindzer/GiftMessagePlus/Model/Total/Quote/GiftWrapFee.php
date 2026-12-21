<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Model\Total\Quote;

use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;
use Mindzer\GiftMessagePlus\Model\Config;

/**
 * Adds the gift wrap fee to the cart totals: fee x number of wrapped units.
 */
class GiftWrapFee extends AbstractTotal
{
    public const CODE = 'mindzer_giftwrap';

    public $config;
    public $priceCurrency;

    public function __construct(
        Config $config,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->config = $config;
        $this->priceCurrency = $priceCurrency;
        $this->setCode(self::CODE);
    }

    public function collect(
        Quote $quote,
        ShippingAssignmentInterface $shippingAssignment,
        Total $total
    ) {
        parent::collect($quote, $shippingAssignment, $total);

        $items = $shippingAssignment->getItems();
        if (!count($items)) {
            return $this;
        }

        $storeId = (int) $quote->getStoreId();
        if (!$this->config->isEnabled($storeId)) {
            return $this;
        }

        $wrappedQty = 0.0;
        foreach ($items as $item) {
            if ($item->getParentItem()) {
                continue;
            }
            if ((int) $item->getData('mindzer_gift_wrap') === 1) {
                $wrappedQty += (float) $item->getQty();
            }
        }

        $baseAmount = $wrappedQty * $this->config->getWrapFee($storeId);
        $amount = $this->priceCurrency->convert($baseAmount, $quote->getStore());

        $total->setBaseTotalAmount(self::CODE, $baseAmount);
        $total->setTotalAmount(self::CODE, $amount);

        return $this;
    }

    public function fetch(Quote $quote, Total $total)
    {
        $amount = (float) $total->getData(self::CODE . '_amount');
        if ($amount <= 0) {
            return [];
        }

        return [
            'code' => self::CODE,
            'title' => __('Gift Wrapping'),
            'value' => $amount,
        ];
    }
}
