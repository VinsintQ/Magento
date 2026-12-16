<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\ViewModel;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mindzer\GiftMessagePlus\Model\Config;

class CartGiftSummary implements ArgumentInterface
{
    public $checkoutSession;
    public $config;

    public function __construct(
        CheckoutSession $checkoutSession,
        Config $config
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->config = $config;
    }

    public function getGiftItems(): array
    {
        $quote = $this->checkoutSession->getQuote();
        if (!$this->config->isEnabled((int) $quote->getStoreId())) {
            return [];
        }

        $rows = [];
        foreach ($quote->getAllVisibleItems() as $item) {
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
