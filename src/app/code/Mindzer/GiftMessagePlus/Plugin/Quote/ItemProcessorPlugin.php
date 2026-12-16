<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Plugin\Quote;

use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Processor;
use Mindzer\GiftMessagePlus\Model\Config;

/**
 * Copies the gift message and gift wrap choice from the add-to-cart request to the cart item.
 */
class ItemProcessorPlugin
{
    public function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * @param Processor $subject
     * @param mixed $result
     * @param Item $item
     * @param DataObject $request
     * @param Product $candidate
     * @return mixed
     */
    public function afterPrepareItem(
        Processor $subject,
        $result,
        Item $item,
        DataObject $request,
        Product $candidate
    ) {
        if ($item->getParentItem()) {
            return $result;
        }

        $quote = $item->getQuote();
        $storeId = (int) ($quote ? $quote->getStoreId() : $item->getStoreId());
        if (!$this->config->isEnabled($storeId)) {
            return $result;
        }

        $message = trim((string) $request->getData('mindzer_gift_message'));
        if ($message !== '') {
            $item->setData('mindzer_gift_message', mb_substr($message, 0, Config::MAX_MESSAGE_LENGTH));
        }
        $item->setData('mindzer_gift_wrap', $request->getData('mindzer_gift_wrap') ? 1 : 0);

        return $result;
    }
}
