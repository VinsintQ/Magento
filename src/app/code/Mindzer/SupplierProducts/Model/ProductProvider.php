<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model;

use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Serialize\Serializer\Json;
use Mindzer\SupplierProducts\Model\Api\ApiException;
use Mindzer\SupplierProducts\Model\Api\Client;
use Mindzer\SupplierProducts\Model\Api\ResponseParser;
use Mindzer\SupplierProducts\Model\Cache\Type as CacheType;
use Psr\Log\LoggerInterface;

/**
 * Returns the supplier's products, fetching them from the API only when the cache is empty.
 *
 * Cache entries (all in the "Supplier Products" cache type):
 *  - fresh:   the product list, kept for the configured lifetime (default 15 min)
 *  - stale:   the same list kept for 7 days, shown if the API is down when "fresh" expires
 *  - failure: a 60-second marker after a failed call, so an outage does not add the
 *             request timeout to every page view
 */
class ProductProvider
{
    private const MAX_PAGES = 50;
    private const STALE_LIFETIME = 604800;
    private const FAILURE_LIFETIME = 60;

    /** @var SupplierProduct[]|null per-request memo */
    private ?array $products = null;

    public function __construct(
        private readonly Config $config,
        private readonly Client $client,
        private readonly ResponseParser $parser,
        private readonly CacheType $cache,
        private readonly Json $json,
        private readonly EventManager $eventManager,
        private readonly PageCacheIdentity $pageCacheIdentity,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Storefront entry point. Never throws: on failure it logs and returns the last good list, or [].
     *
     * @return SupplierProduct[]
     */
    public function getProducts(): array
    {
        if ($this->products !== null) {
            return $this->products;
        }
        if (!$this->config->isConfigured()) {
            return $this->products = [];
        }

        $fresh = $this->load('fresh');
        if ($fresh !== null) {
            return $this->products = $fresh;
        }

        if ($this->cache->load($this->key('failure')) !== false) {
            return $this->products = $this->load('stale') ?? [];
        }

        try {
            return $this->refresh();
        } catch (\Throwable $e) {
            $this->logger->error('Supplier products could not be fetched: ' . $e->getMessage());
            $this->cache->save('1', $this->key('failure'), [], self::FAILURE_LIFETIME);

            return $this->products = $this->load('stale') ?? [];
        }
    }

    /**
     * Calls the API now and replaces the cached list. Used by cron, the CLI command,
     * and the storefront on a cache miss.
     *
     * @return SupplierProduct[]
     * @throws ApiException
     */
    public function refresh(): array
    {
        $products = $this->fetchAll();

        $serialized = $this->json->serialize(array_map(
            static fn (SupplierProduct $product): array => $product->toArray(),
            $products
        ));
        $signature = $this->getDisplaySignature($serialized, $products);
        $previousSignature = $this->cache->load($this->key('signature'));

        $this->cache->save($serialized, $this->key('fresh'), [], $this->config->getCacheLifetime());
        $this->cache->save($serialized, $this->key('stale'), [], self::STALE_LIFETIME);
        $this->cache->save($signature, $this->key('signature'), [], self::STALE_LIFETIME);
        $this->cache->remove($this->key('failure'));

        if ($previousSignature !== $signature) {
            // The list changed, or a special price started/ended: drop cached product pages so shoppers see it.
            $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $this->pageCacheIdentity]);
        }

        return $this->products = $products;
    }

    /**
     * Changes when the data changes or when any special price becomes active/inactive.
     * Cron calls refresh() every 15 minutes, so a sale that starts or ends is reflected on
     * full-page-cached product pages within 15 minutes, even if the API data is unchanged.
     *
     * @param SupplierProduct[] $products
     */
    private function getDisplaySignature(string $serialized, array $products): string
    {
        $active = [];
        foreach ($products as $i => $product) {
            if ($product->isSpecialActive()) {
                $active[] = $i;
            }
        }

        return sha1($serialized . '|' . implode(',', $active));
    }

    /**
     * Forget everything cached (after the admin changes the settings).
     */
    public function invalidate(): void
    {
        $this->products = null;
        $this->cache->clean();
        $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $this->pageCacheIdentity]);
    }

    /**
     * Follows pagination until the API has no more pages.
     *
     * @return SupplierProduct[]
     * @throws ApiException
     */
    private function fetchAll(): array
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

    /**
     * @return SupplierProduct[]|null
     */
    private function load(string $kind): ?array
    {
        $data = $this->cache->load($this->key($kind));
        if ($data === false || $data === '') {
            return null;
        }
        try {
            $rows = $this->json->unserialize($data);
        } catch (\InvalidArgumentException) {
            return null;
        }
        if (!is_array($rows)) {
            return null;
        }

        return array_map(static fn (array $row): SupplierProduct => SupplierProduct::fromArray($row), $rows);
    }

    private function key(string $kind): string
    {
        return 'mz_supplier_products_v2_' . $kind . '_' . $this->config->getFingerprint();
    }
}
