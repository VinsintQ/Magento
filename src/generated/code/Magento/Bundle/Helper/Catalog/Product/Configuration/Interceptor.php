<?php
namespace Magento\Bundle\Helper\Catalog\Product\Configuration;

/**
 * Interceptor class for @see \Magento\Bundle\Helper\Catalog\Product\Configuration
 */
class Interceptor extends \Magento\Bundle\Helper\Catalog\Product\Configuration implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Framework\App\Helper\Context $context, \Magento\Catalog\Helper\Product\Configuration $productConfiguration, \Magento\Framework\Pricing\Helper\Data $pricingHelper, \Magento\Framework\Escaper $escaper, ?\Magento\Framework\Serialize\Serializer\Json $serializer = null, ?\Magento\Bundle\Pricing\Price\TaxPrice $taxHelper = null, ?\Magento\Framework\Pricing\PriceCurrencyInterface $priceCurrency = null)
    {
        $this->___init();
        parent::__construct($context, $productConfiguration, $pricingHelper, $escaper, $serializer, $taxHelper, $priceCurrency);
    }

    /**
     * {@inheritdoc}
     */
    public function getBundleOptions(\Magento\Catalog\Model\Product\Configuration\Item\ItemInterface $item)
    {
        $pluginInfo = $this->pluginList->getNext($this->subjectType, 'getBundleOptions');
        return $pluginInfo ? $this->___callPlugins('getBundleOptions', func_get_args(), $pluginInfo) : parent::getBundleOptions($item);
    }
}
