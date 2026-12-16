<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Block\Adminhtml\Order;

use Magento\Sales\Block\Adminhtml\Order\AbstractOrder;

class GiftMessages extends AbstractOrder
{
    public function getGiftItems(): array
    {
        $rows = [];
        foreach ($this->getOrder()->getAllVisibleItems() as $item) {
            $message = (string) $item->getData('mindzer_gift_message');
            $wrap = (int) $item->getData('mindzer_gift_wrap') === 1;
            if ($message === '' && !$wrap) {
                continue;
            }
            $rows[] = [
                'name' => (string) $item->getName(),
                'message' => $message,
                'wrap' => $wrap,
            ];
        }

        return $rows;
    }
}
