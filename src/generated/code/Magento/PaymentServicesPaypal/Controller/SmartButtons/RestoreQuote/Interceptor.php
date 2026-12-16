<?php
namespace Magento\PaymentServicesPaypal\Controller\SmartButtons\RestoreQuote;

/**
 * Interceptor class for @see \Magento\PaymentServicesPaypal\Controller\SmartButtons\RestoreQuote
 */
class Interceptor extends \Magento\PaymentServicesPaypal\Controller\SmartButtons\RestoreQuote implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Checkout\Model\Session $checkoutSession, \Magento\PaymentServicesPaypal\Model\ShippingCallback\QuoteStateManager $quoteStateManager, \Magento\Framework\Controller\Result\JsonFactory $jsonFactory, \Psr\Log\LoggerInterface $logger)
    {
        $this->___init();
        parent::__construct($checkoutSession, $quoteStateManager, $jsonFactory, $logger);
    }

    /**
     * {@inheritdoc}
     */
    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $pluginInfo = $this->pluginList->getNext($this->subjectType, 'execute');
        return $pluginInfo ? $this->___callPlugins('execute', func_get_args(), $pluginInfo) : parent::execute();
    }
}
