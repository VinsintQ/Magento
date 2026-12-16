<?php
namespace Magento\Downloadable\Block\Adminhtml\Sales\Items\Column\Downloadable\Name;

/**
 * Interceptor class for @see \Magento\Downloadable\Block\Adminhtml\Sales\Items\Column\Downloadable\Name
 */
class Interceptor extends \Magento\Downloadable\Block\Adminhtml\Sales\Items\Column\Downloadable\Name implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Backend\Block\Template\Context $context, \Magento\CatalogInventory\Api\StockRegistryInterface $stockRegistry, \Magento\CatalogInventory\Api\StockConfigurationInterface $stockConfiguration, \Magento\Framework\Registry $registry, \Magento\Catalog\Model\Product\OptionFactory $optionFactory, \Magento\Downloadable\Model\Link\PurchasedFactory $purchasedFactory, \Magento\Downloadable\Model\ResourceModel\Link\Purchased\Item\CollectionFactory $itemsFactory, array $data = [], ?\Magento\Catalog\Helper\Data $catalogHelper = null)
    {
        $this->___init();
        parent::__construct($context, $stockRegistry, $stockConfiguration, $registry, $optionFactory, $purchasedFactory, $itemsFactory, $data, $catalogHelper);
    }

    /**
     * {@inheritdoc}
     */
    public function getInvoice()
    {
        $pluginInfo = $this->pluginList->getNext($this->subjectType, 'getInvoice');
        return $pluginInfo ? $this->___callPlugins('getInvoice', func_get_args(), $pluginInfo) : parent::getInvoice();
    }
}
