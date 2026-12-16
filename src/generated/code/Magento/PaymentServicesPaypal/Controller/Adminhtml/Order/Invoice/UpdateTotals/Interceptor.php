<?php
namespace Magento\PaymentServicesPaypal\Controller\Adminhtml\Order\Invoice\UpdateTotals;

/**
 * Interceptor class for @see \Magento\PaymentServicesPaypal\Controller\Adminhtml\Order\Invoice\UpdateTotals
 */
class Interceptor extends \Magento\PaymentServicesPaypal\Controller\Adminhtml\Order\Invoice\UpdateTotals implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Backend\App\Action\Context $context, \Magento\PaymentServicesPaypal\Model\CustomCapture\InvoiceContext $invoiceContext, \Magento\Framework\View\Result\PageFactory $resultPageFactory, \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory, \Magento\Framework\Controller\Result\RawFactory $resultRawFactory, \Magento\Sales\Api\OrderRepositoryInterface $orderRepository, \Magento\Sales\Model\Service\InvoiceService $invoiceService, \Psr\Log\LoggerInterface $logger)
    {
        $this->___init();
        parent::__construct($context, $invoiceContext, $resultPageFactory, $resultJsonFactory, $resultRawFactory, $orderRepository, $invoiceService, $logger);
    }

    /**
     * {@inheritdoc}
     */
    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $pluginInfo = $this->pluginList->getNext($this->subjectType, 'execute');
        return $pluginInfo ? $this->___callPlugins('execute', func_get_args(), $pluginInfo) : parent::execute();
    }

    /**
     * {@inheritdoc}
     */
    public function dispatch(\Magento\Framework\App\RequestInterface $request)
    {
        $pluginInfo = $this->pluginList->getNext($this->subjectType, 'dispatch');
        return $pluginInfo ? $this->___callPlugins('dispatch', func_get_args(), $pluginInfo) : parent::dispatch($request);
    }
}
