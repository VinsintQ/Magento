<?php
declare(strict_types=1);

namespace Mindzer\EcoRating\Block;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Mindzer\EcoRating\Model\EcoRatingCalculator;

class CategoryEcoPanel extends Template
{
    public $registry;
    public $collectionFactory;
    public $productRepository;
    public $calculator;

    public function __construct(
        Context $context,
        Registry $registry,
        CollectionFactory $collectionFactory,
        ProductRepositoryInterface $productRepository,
        EcoRatingCalculator $calculator,
        array $data = []
    ) {
        $this->registry = $registry;
        $this->collectionFactory = $collectionFactory;
        $this->productRepository = $productRepository;
        $this->calculator = $calculator;
        parent::__construct($context, $data);
    }

   public function getRatings(): array
{
    $category = $this->registry->registry('current_category');
    if (!$category) {
        return [];
    }

    $storeId = (int) $this->_storeManager->getStore()->getId();

    $collection = $this->collectionFactory->create();
    $collection->setStoreId($storeId)
        ->addCategoryFilter($category)
        ->addStoreFilter()
        ->addAttributeToSelect('*')
        ->addAttributeToFilter('status', Status::STATUS_ENABLED)
        ->addAttributeToFilter('visibility', ['in' => [
            Visibility::VISIBILITY_IN_CATALOG,
            Visibility::VISIBILITY_BOTH,
        ]])
        ->setOrder('entity_id', 'ASC');

    $ratings = [];
    foreach ($collection as $product) {
        $ratings[] = [
            'name' => (string) $product->getName(),
            'rating' => $this->calculator->calculate($product),
            'materials' => implode(', ', $this->calculator->getMaterials($product)),
        ];
    }

    return $ratings;
}
}
