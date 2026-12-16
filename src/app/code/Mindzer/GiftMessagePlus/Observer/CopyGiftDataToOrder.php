<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;

/**
 * Copies gift data from the cart items to the order items when the order is placed.
 */
class CopyGiftDataToOrder implements ObserverInterface
{
    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getData('order');
        $quote = $observer->getEvent()->getData('quote');
        if (!$order instanceof Order || !$quote instanceof Quote) {
            return;
        }

        foreach ($order->getAllItems() as $orderItem) {
            $quoteItem = $quote->getItemById($orderItem->getQuoteItemId());
            if (!$quoteItem) {
                continue;
            }
            $orderItem->setData('mindzer_gift_message', $quoteItem->getData('mindzer_gift_message'));
            $orderItem->setData('mindzer_gift_wrap', (int) $quoteItem->getData('mindzer_gift_wrap'));
        }
    }
}
