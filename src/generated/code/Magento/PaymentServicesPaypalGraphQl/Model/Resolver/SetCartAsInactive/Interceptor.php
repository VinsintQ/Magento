<?php
namespace Magento\PaymentServicesPaypalGraphQl\Model\Resolver\SetCartAsInactive;

/**
 * Interceptor class for @see \Magento\PaymentServicesPaypalGraphQl\Model\Resolver\SetCartAsInactive
 */
class Interceptor extends \Magento\PaymentServicesPaypalGraphQl\Model\Resolver\SetCartAsInactive implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Quote\Api\CartRepositoryInterface $cartRepository, \Magento\QuoteGraphQl\Model\Cart\GetCartForUser $getCartForUser, \Psr\Log\LoggerInterface $logger)
    {
        $this->___init();
        parent::__construct($cartRepository, $getCartForUser, $logger);
    }

    /**
     * {@inheritdoc}
     */
    public function resolve(\Magento\Framework\GraphQl\Config\Element\Field $field, $context, \Magento\Framework\GraphQl\Schema\Type\ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $pluginInfo = $this->pluginList->getNext($this->subjectType, 'resolve');
        return $pluginInfo ? $this->___callPlugins('resolve', func_get_args(), $pluginInfo) : parent::resolve($field, $context, $info, $value, $args);
    }
}
