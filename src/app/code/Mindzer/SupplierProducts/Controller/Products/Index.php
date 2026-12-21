<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Controller\Products;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Mindzer\SupplierProducts\ViewModel\SupplierProducts;


class Index implements HttpGetActionInterface
{
    public function __construct(
        private readonly JsonFactory $jsonFactory,
        private readonly SupplierProducts $viewModel
    ) {
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        
        $result->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);

        if (!$this->viewModel->isEnabled()) {
            return $result->setData(['taxNote' => null, 'products' => []]);
        }

        return $result->setData($this->viewModel->getProductsData());
    }
}
