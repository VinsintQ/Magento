<?php
namespace Magento\Sales\Api\Data;

/**
 * ExtensionInterface class for @see \Magento\Sales\Api\Data\InvoiceCreationArgumentsInterface
 */
interface InvoiceCreationArgumentsExtensionInterface extends \Magento\Framework\Api\ExtensionAttributesInterface
{
    /**
     * @return float|null
     */
    public function getCustomCaptureAmount();

    /**
     * @param float $customCaptureAmount
     * @return $this
     */
    public function setCustomCaptureAmount($customCaptureAmount);

    /**
     * @return string|null
     */
    public function getCustomCaptureAmountReason();

    /**
     * @param string $customCaptureAmountReason
     * @return $this
     */
    public function setCustomCaptureAmountReason($customCaptureAmountReason);
}
