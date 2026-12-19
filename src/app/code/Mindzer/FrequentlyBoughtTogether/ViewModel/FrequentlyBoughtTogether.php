<?php

declare(strict_types=1);

namespace Mindzer\FrequentlyBoughtTogether\ViewModel;

use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Config as CatalogConfig;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mindzer\FrequentlyBoughtTogether\Model\Config;

/**
 * Supplies the "Frequently Bought Together" block with data.
 *
 * Hyvä favours view models over custom Block classes: the template stays on the generic
 * Template block and fetches this via $viewModels->require(). Because this class implements
 * IdentityInterface, Hyvä adds the related products' cache tags to the product page, so the
 * full-page cache is flushed when one of the bundled products changes price or stock.
 */
class FrequentlyBoughtTogether implements ArgumentInterface, IdentityInterface
{
    /**
     * Only products that can go into the cart with no choices from the shopper. The core
     * `related_product` add-to-cart parameter adds each product with qty 1 and no options,
     * so configurables, bundles, grouped products or anything with a required custom
     * option would fail.
     */
    private const ADDABLE_TYPES = [Type::TYPE_SIMPLE, Type::TYPE_VIRTUAL];

    /** Read a few more than we show, so out-of-stock products can be skipped. */
    private const CANDIDATE_POOL = 10;

    private const IMAGE_ID = 'related_products_list';

    /** @var array<int, array<int, array<string, mixed>>> */
    private array $itemsByProductId = [];

    /** @var string[] */
    private array $identities = [];

    public function __construct(
        private readonly Config $config,
        private readonly CatalogConfig $catalogConfig,
        private readonly Visibility $productVisibility,
        private readonly ImageHelper $imageHelper,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly UrlInterface $urlBuilder,
        private readonly Json $json
    ) {
    }

    public function isAvailableFor(Product $product): bool
    {
        return $this->config->isEnabled()
            && $product->isSalable()
            && $this->getItems($product) !== [];
    }

    /**
     * Up to N salable related products, in the admin's "Related Products" position order.
     *
     * @return array<int, array{id: int, name: string, url: string, image: string, price: float, priceFormatted: string}>
     */
    public function getItems(Product $product): array
    {
        $productId = (int) $product->getId();
        if (isset($this->itemsByProductId[$productId])) {
            return $this->itemsByProductId[$productId];
        }

        // Same loading pattern as core ProductList\Related::_addProductAttributesAndPrices():
        // without the price attributes and the price index join, final price comes out as 0.
        $collection = $product->getRelatedProductCollection()
            ->addAttributeToSelect($this->catalogConfig->getProductAttributes())
            ->addMinimalPrice()
            ->addFinalPrice()
            ->addTaxPercents()
            ->addAttributeToFilter('type_id', ['in' => self::ADDABLE_TYPES])
            ->addAttributeToFilter('required_options', 0)
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->setVisibility($this->productVisibility->getVisibleInCatalogIds())
            ->addStoreFilter()
            ->addUrlRewrite()
            ->setPositionOrder()
            ->setPageSize(self::CANDIDATE_POOL);

        $limit = $this->config->getMaxItems();
        $items = [];

        /** @var Product $related */
        foreach ($collection as $related) {
            if (count($items) >= $limit) {
                break;
            }
            if (!$related->isSalable()) {
                continue;
            }
            $items[] = $this->toItem($related);
            array_push($this->identities, ...$related->getIdentities());
        }

        return $this->itemsByProductId[$productId] = $items;
    }

    /**
     * @return array{id: int, name: string, url: string, image: string, price: float, priceFormatted: string}
     */
    public function getMainItem(Product $product): array
    {
        return $this->toItem($product);
    }

    public function formatPrice(float $amount): string
    {
        // format() does not convert currency again; the amounts are already in the
        // shopper's display currency because they come from the pricing framework.
        return $this->priceCurrency->format($amount, false);
    }

    /**
     * Everything the Alpine component needs, passed as a data attribute (not as inline JS),
     * which keeps the inline script static and CSP friendly.
     */
    public function getJsConfig(Product $product): string
    {
        $main = $this->getMainItem($product);
        $prices = [];
        foreach ($this->getItems($product) as $item) {
            $prices[(string) $item['id']] = $item['price'];
        }

        return $this->json->serialize([
            'mainProductId' => $main['id'],
            'mainPrice' => $main['price'],
            'prices' => $prices,
            'addUrl' => $this->urlBuilder->getUrl('checkout/cart/add'),
            'labels' => [
                'one' => (string) __('Add to Cart'),
                'many' => (string) __('Add all %1 to Cart'),
                'adding' => (string) __('Adding...'),
            ],
            'messages' => [
                'added' => (string) __('%1 items were added to your cart.'),
                'addedOne' => (string) __('The item was added to your cart.'),
                'chooseOptions' => (string) __('Please choose the options for this product first.'),
                'error' => (string) __('Sorry, we could not add these items to your cart. Please try again.'),
            ],
        ]);
    }

    public function getIdentities(): array
    {
        return array_values(array_unique($this->identities));
    }

    /**
     * @return array{id: int, name: string, url: string, image: string, price: float, priceFormatted: string}
     */
    private function toItem(Product $product): array
    {
        $price = (float) $product->getPriceInfo()
            ->getPrice(FinalPrice::PRICE_CODE)
            ->getAmount()
            ->getValue();

        return [
            'id' => (int) $product->getId(),
            'name' => (string) $product->getName(),
            'url' => (string) $product->getProductUrl(),
            'image' => (string) $this->imageHelper->init($product, self::IMAGE_ID)->getUrl(),
            'price' => $price,
            'priceFormatted' => $this->formatPrice($price),
        ];
    }
}