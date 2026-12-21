<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model;

use Mindzer\SupplierProducts\Model\Api\ApiException;
use Mindzer\SupplierProducts\Model\Api\Client;
use Psr\Log\LoggerInterface;

/**
 * Fetches the supplier's products from the API on every call. Nothing is cached or imported.
 */
class ProductProvider
{
    private const MAX_PAGES = 50;

    public function __construct(
        private readonly Config $config,
        private readonly Client $client,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Never throws: on failure it logs the error and returns [].
     *
     * @return SupplierProduct[]
     */
    public function getProducts(): array
    {
        if (!$this->config->isConfigured()) {
            return [];
        }
        try {
            return $this->fetchAll();
        } catch (\Throwable $e) {
            $this->logger->error('Supplier products could not be fetched: ' . $e->getMessage());

            return [];
        }
    }

    /**
     * @return SupplierProduct[]
     * @throws ApiException
     */
    public function fetchAll(): array
    {
        $url = $this->config->getApiUrl();
        $separator = str_contains($url, '?') ? '&' : '?';
        $products = [];
        $page = 1;

        do {
            $payload = $this->client->get($url . $separator . 'page=' . $page);
            if (!is_array($payload['products'] ?? null)) {
                throw new ApiException(__('Supplier API response has no product list.'));
            }

            foreach ($payload['products'] as $item) {
                if (empty($item['sku']) || empty($item['name'])) {
                    $this->logger->warning('Skipped a supplier product with no SKU or name.');
                    continue;
                }
                $products[] = $this->createProduct($item, $payload);
            }

            $totalPages = (int)($payload['meta']['total_pages'] ?? 1);
            $page++;
        } while ($page <= min($totalPages, self::MAX_PAGES));

        return $products;
    }

    private function createProduct(array $item, array $payload): SupplierProduct
    {
        return new SupplierProduct(
            (string)$item['sku'],
            (array)$item['name'],
            $this->toFloat($item['price'] ?? null),
            $payload['currency'] ?? null,
            $this->toFloat($item['special_price'] ?? null),
            $this->toTimestamp($item['special_from'] ?? null),
            $this->toTimestamp($item['special_to'] ?? null),
            isset($item['is_in_stock']) ? (bool)$item['is_in_stock'] : null,
            $this->toFloat($payload['tax'] ?? null)
        );
    }

    private function toFloat(mixed $value): ?float
    {
        return is_numeric($value) ? (float)$value : null;
    }

    private function toTimestamp(?string $value): ?int
    {
        return $value ? (strtotime($value) ?: null) : null;
    }
}