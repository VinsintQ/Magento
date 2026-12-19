<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Cron;

use Mindzer\SupplierProducts\Model\Config;
use Mindzer\SupplierProducts\Model\ProductProvider;
use Psr\Log\LoggerInterface;

/**
 * Keeps the cache warm so shoppers never wait for the supplier API.
 */
class RefreshProducts
{
    public function __construct(
        private readonly Config $config,
        private readonly ProductProvider $provider,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): void
    {
        if (!$this->config->isConfigured()) {
            return;
        }
        try {
            $count = count($this->provider->refresh());
            $this->logger->info(sprintf('Cron refreshed %d supplier products.', $count));
        } catch (\Throwable $e) {
            // The previous list stays in the stale cache and keeps being shown.
            $this->logger->error('Cron refresh of supplier products failed: ' . $e->getMessage());
        }
    }
}
