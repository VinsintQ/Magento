<?php
namespace Magento\Sales\Api\Data;

/**
 * Extension class for @see \Magento\Sales\Api\Data\InvoiceCreationArgumentsInterface
 */
class InvoiceCreationArgumentsExtension extends \Magento\Framework\Api\AbstractSimpleObject implements InvoiceCreationArgumentsExtensionInterface
{
    /**
     * @return float|null
     */
    public function getCustomCaptureAmount()
    {
        return $this->_get('custom_capture_amount');
    }

    /**
     * @param float $customCaptureAmount
     * @return $this
     */
    public function setCustomCaptureAmount($customCaptureAmount)
    {
        $this->setData('custom_capture_amount', $customCaptureAmount);
        return $this;
    }

    /**
     * @return string|null
     */
    public function getCustomCaptureAmountReason()
    {
        return $this->_get('custom_capture_amount_reason');
    }

    /**
     * @param string $customCaptureAmountReason
     * @return $this
     */
    public function setCustomCaptureAmountReason($customCaptureAmountReason)
    {
        $this->setData('custom_capture_amount_reason', $customCaptureAmountReason);
        return $this;
    }
}
