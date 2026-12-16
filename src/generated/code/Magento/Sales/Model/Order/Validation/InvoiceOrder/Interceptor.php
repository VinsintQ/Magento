<?php
namespace Magento\Sales\Model\Order\Validation\InvoiceOrder;

/**
 * Interceptor class for @see \Magento\Sales\Model\Order\Validation\InvoiceOrder
 */
class Interceptor extends \Magento\Sales\Model\Order\Validation\InvoiceOrder implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Sales\Model\Order\Invoice\InvoiceValidatorInterface $invoiceValidator, \Magento\Sales\Model\Order\OrderValidatorInterface $orderValidator, \Magento\Sales\Model\ValidatorResultMerger $validatorResultMerger)
    {
        $this->___init();
        parent::__construct($invoiceValidator, $orderValidator, $validatorResultMerger);
    }

    /**
     * {@inheritdoc}
     */
    public function validate(\Magento\Sales\Api\Data\OrderInterface $order, \Magento\Sales\Api\Data\InvoiceInterface $invoice, $capture = false, array $items = [], $notify = false, $appendComment = false, ?\Magento\Sales\Api\Data\InvoiceCommentCreationInterface $comment = null, ?\Magento\Sales\Api\Data\InvoiceCreationArgumentsInterface $arguments = null)
    {
        $pluginInfo = $this->pluginList->getNext($this->subjectType, 'validate');
        return $pluginInfo ? $this->___callPlugins('validate', func_get_args(), $pluginInfo) : parent::validate($order, $invoice, $capture, $items, $notify, $appendComment, $comment, $arguments);
    }
}
