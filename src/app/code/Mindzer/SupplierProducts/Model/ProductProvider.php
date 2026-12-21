<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model;

use Mindzer\SupplierProducts\Model\Api\ApiException;
use Mindzer\SupplierProducts\Model\Api\Client;
use Mindzer\SupplierProducts\Model\Api\ResponseParser;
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
        private readonly ResponseParser $parser,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Storefront entry point. Never throws: on failure it logs the error and returns [].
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
     * Calls the API and follows pagination until the last page.
     *
     * @return SupplierProduct[]
     * @throws ApiException
     */
    public function fetchAll(): array
    {
        $baseUrl = $this->config->getApiUrl();
        $url = $baseUrl;
        $visited = [];
        $products = [];
        $skipped = 0;
        $reportedTotal = null;
        $page = 0;

        while ($url !== null && $page < self::MAX_PAGES) {
            if (isset($visited[$url])) {
                break; // API pointed back to a page we already read
            }
            $visited[$url] = true;
            $page++;

            $payload = $this->client->get($url);
            $items = $this->parser->extractItems($payload);

            if ($items === null) {
                if ($page === 1) {
                    throw new ApiException(__(
                        'Supplier API response has no recognisable product list. Top-level keys: %1',
                        implode(', ', array_slice(array_map('strval', array_keys($payload)), 0, 20))
                    ));
                }
                break;
            }

            $currency = $this->parser->getDefaultCurrency($payload);
            $taxRate = $this->parser->getTaxRate($payload);
            foreach ($items as $item) {
                $product = $this->parser->normalize($item, $currency, $taxRate);
                if ($product === null) {
                    $skipped++;
                    continue;
                }
                $products[] = $product;
            }

            $reportedTotal ??= $this->parser->getReportedTotal($payload);

            $next = $items === [] ? null : $this->parser->getNextPageUrl($payload, $url);
            if ($next !== null && !$this->parser->isSameHost($next, $baseUrl)) {
                // Never send the credentials to a host other than the configured one.
                $this->logger->warning('Ignored supplier pagination link to another host: ' . $next);
                $next = null;
            }
            $url = $next;
        }

        if ($url !== null) {
            $this->logger->warning(sprintf('Stopped after %d pages; the supplier list may be incomplete.', self::MAX_PAGES));
        }
        if ($skipped > 0) {
            $this->logger->warning(sprintf('Skipped %d supplier items with no name or identifier.', $skipped));
        }
        if ($reportedTotal !== null && $reportedTotal > count($products)) {
            $this->logger->warning(sprintf(
                'Supplier API reports %d products but %d were received.',
                $reportedTotal,
                count($products)
            ));
        }

        return $products;
    }
}
