<?php
namespace Magento\PaymentServicesPaypal\Controller\Adminhtml\Onboarding\Status;

/**
 * Interceptor class for @see \Magento\PaymentServicesPaypal\Controller\Adminhtml\Onboarding\Status
 */
class Interceptor extends \Magento\PaymentServicesPaypal\Controller\Adminhtml\Onboarding\Status implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Backend\App\Action\Context $context, \Magento\PaymentServicesBase\Model\MerchantService $merchantService, \Magento\PaymentServicesPaypal\Model\PaypalMerchantResolver $paypalMerchantResolver, \Magento\PaymentServicesBase\Model\Config $config, \Psr\Log\LoggerInterface $logger)
    {
        $this->___init();
        parent::__construct($context, $merchantService, $paypalMerchantResolver, $config, $logger);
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
