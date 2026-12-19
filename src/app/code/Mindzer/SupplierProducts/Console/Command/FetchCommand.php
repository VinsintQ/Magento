<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Console\Command;

use Mindzer\SupplierProducts\Model\Api\Client;
use Mindzer\SupplierProducts\Model\Config;
use Mindzer\SupplierProducts\Model\ProductProvider;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento mindzer:supplier-products:fetch         fetch now, refresh the cache, print the list
 * bin/magento mindzer:supplier-products:fetch --raw   print the raw JSON of the first page
 */
class FetchCommand extends Command
{
    public function __construct(
        private readonly Config $config,
        private readonly ProductProvider $provider,
        private readonly Client $client
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('mindzer:supplier-products:fetch')
            ->setDescription('Fetch products from the supplier API, refresh the cache and list them')
            ->addOption('raw', null, InputOption::VALUE_NONE, 'Print the raw JSON of the first page instead');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->config->isConfigured()) {
            $output->writeln('<error>Module is disabled, or the API URL, token or private key is missing.</error>');

            return Command::FAILURE;
        }

        try {
            if ($input->getOption('raw')) {
                $payload = $this->client->get($this->config->getApiUrl());
                $output->writeln((string)json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

                return Command::SUCCESS;
            }

            $products = $this->provider->refresh();
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $table = new Table($output);
        $table->setHeaders(['#', 'SKU', 'Name (en)', 'Price', 'Special now', 'Currency', 'Stock']);
        foreach ($products as $i => $product) {
            $table->addRow([
                $i + 1,
                $product->getSku() ?? '',
                $product->getName('en'),
                $this->formatNumber($product->getPrice()),
                $product->isSpecialActive() ? $this->formatNumber($product->getSpecialPrice()) : '',
                $product->getCurrency() ?? '(store base)',
                match ($product->isInStock()) { true => 'in', false => 'OUT', null => '?' },
            ]);
        }
        $table->render();
        $output->writeln(sprintf('<info>%d products cached. Details: var/log/mindzer_supplier_products.log</info>', count($products)));

        return Command::SUCCESS;
    }

    private function formatNumber(?float $value): string
    {
        return $value === null ? '(none)' : rtrim(rtrim(sprintf('%.4f', $value), '0'), '.');
    }
}
