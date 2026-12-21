<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\ViewModel;

use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mindzer\SupplierProducts\Model\Config;
use Mindzer\SupplierProducts\Model\ProductProvider;
use Mindzer\SupplierProducts\Model\SupplierProduct;
use Psr\Log\LoggerInterface;

class SupplierProducts implements ArgumentInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly ProductProvider $provider,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly StoreManagerInterface $storeManager,
        private readonly ResolverInterface $localeResolver,
        private readonly UrlInterface $urlBuilder,
        private readonly LoggerInterface $logger
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->config->isConfigured();
    }

    public function getTitle(): string
    {
        return $this->config->getTitle() ?: (string)__('Products from our supplier');
    }

    /**
     * URL the product page calls to load the list (served by Controller\Products\Index, never cached).
     */
    public function getProductsUrl(): string
    {
        return $this->urlBuilder->getUrl('supplier-products/products');
    }

    /**
     * Fetches the products from the API now and returns them ready to display, as JSON-friendly data.
     */
    public function getProductsData(): array
    {
        $products = $this->provider->getProducts();
        $rows = [];
        foreach ($products as $product) {
            $onSale = $product->isSpecialActive();
            $rows[] = [
                'name' => $this->getName($product),
                'price' => $this->formatPrice($product->getFinalPrice(), $product),
                'regularPrice' => $onSale ? $this->formatPrice($product->getPrice(), $product) : null,
                'onSale' => $onSale,
                'outOfStock' => $product->isInStock() === false,
            ];
        }

        return [
            'taxNote' => $this->getTaxNote($products),
            'products' => $rows,
        ];
    }

    /**
     * Name in the store view's language (en_US -> "en", ar_BH -> "ar"), falling back to English.
     */
    public function getName(SupplierProduct $product): string
    {
        return $product->getName(strtolower(substr((string)$this->localeResolver->getLocale(), 0, 2)));
    }

    /**
     * "Prices exclude 10% tax." when the API sends a tax rate (assumed to be excluded from its prices).
     */
    public function getTaxNote(array $products): ?string
    {
        foreach ($products as $product) {
            $rate = $product->getTaxRate();
            if ($rate !== null && $rate > 0) {
                return (string)__('Prices exclude %1 tax.', rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.') . '%');
            }
        }

        return null;
    }

    /**
     * Shows a supplier price as delivered, in the supplier's currency (store base currency if none),
     * with that currency's own decimals (3 for BHD). No currency conversion is done.
     */
    public function formatPrice(?float $price, SupplierProduct $product): string
    {
        if ($price === null) {
            return (string)__('Price on request');
        }

        $currency = $product->getCurrency();
        try {
            $currency ??= $this->storeManager->getStore()->getBaseCurrencyCode();

            return (string)$this->priceCurrency->format(
                $price,
                false,
                $this->getCurrencyPrecision($currency),
                null,
                $currency
            );
        } catch (\Throwable $e) {
            // Unknown currency code from the supplier: still show the number.
            $this->logger->notice('Could not format supplier price: ' . $e->getMessage());

            return number_format($price, $this->getCurrencyPrecision($currency)) . ($currency ? ' ' . $currency : '');
        }
    }

    private function getCurrencyPrecision(?string $currency): int
    {
        if ($currency && class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter('en@currency=' . $currency, \NumberFormatter::CURRENCY);
            $digits = $formatter->getAttribute(\NumberFormatter::FRACTION_DIGITS);
            if (is_int($digits) && $digits >= 0) {
                return $digits;
            }
        }

        return PriceCurrencyInterface::DEFAULT_PRECISION;
    }
}
