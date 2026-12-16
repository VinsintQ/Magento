<?php
declare(strict_types=1);

namespace Mindzer\EcoRating\Model;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Store\Model\StoreManagerInterface;
use Mindzer\EcoRating\Model\EmissionCalculator;

class EcoRatingCalculator
{
    private const MIN_WEIGHT_KG = 0.1;
    private const DEFAULT_CO2_PER_KG = 6.0;
    private const ECO_COLLECTION_MULTIPLIER = 0.6;
    private const PERFORMANCE_FABRIC_MULTIPLIER = 1.15;
    private const MIN_CONFIDENCE = 0.5;
    private const LOW_CONFIDENCE_PENALTY = 1.1;
    private const MATERIAL_CO2_PER_KG = [
        'organic cotton' => 2.0,
        'hemp' => 1.8,
        'bamboo' => 2.2,
        'recycled' => 2.5,
        'linen' => 2.6,
        'cotton' => 4.5,
        'wool' => 5.5,
        'fleece' => 6.5,
        'cocona® performance fabric' => 6.0,
        'polyester' => 8.0,
        'nylon' => 8.5,
        'spandex' => 8.5,
        'lycra®' => 8.5,
        'lumatech™' => 9.0,
        'heattec®' => 9.0,
        'cooltech™' => 9.0,
        'evercool™' => 9.0,
        'microfiber' => 8.0,
        'mesh' => 7.5,
        'leather' => 11.0,
        'metal' => 10.0,
        'plastic' => 9.5,
    ];

    private const THRESHOLDS = [
        'A' => 4.0,
        'B' => 6.0,
        'C' => 7.2,
        'D' => 8.1,
    ];

    public $productRepository;
    public $storeManager;
    public $emissionCalculator;

    public function __construct(
        ProductRepositoryInterface $productRepository,
        StoreManagerInterface $storeManager,
        EmissionCalculator $emissionCalculator
    ) {
        $this->productRepository = $productRepository;
        $this->storeManager = $storeManager;
        $this->emissionCalculator = $emissionCalculator;
    }

    public function calculate(ProductInterface $product): string
    {
        $variants = [$product];
        if ($product->getTypeId() === Configurable::TYPE_CODE) {
            $variants = $product->getTypeInstance()->getUsedProducts($product) ?: [$product];
        }

        $storeId = (int) $this->storeManager->getStore()->getId();
        $scores = [];
        foreach ($variants as $variant) {
            $variant = $this->productRepository->getById((int) $variant->getId(), false, $storeId, true);
            $materials = $this->getMaterials($variant) ?: $this->getMaterials($product);
            $weight = max((float) $variant->getWeight(), self::MIN_WEIGHT_KG);
            $scores[] = $this->getCo2PerKg($materials) * $weight;
        }

        $co2 = array_sum($scores) / count($scores);
        if ((bool) $product->getData('eco_collection')) {
            $co2 *= self::ECO_COLLECTION_MULTIPLIER;
        }
        if ((bool) $product->getData('performance_fabric')) {
            $co2 *= self::PERFORMANCE_FABRIC_MULTIPLIER;
        }

        $confidence = $this->emissionCalculator->calculate($co2, (string) $product->getSku());
        if ($confidence < self::MIN_CONFIDENCE) {
            $co2 *= self::LOW_CONFIDENCE_PENALTY;
        }

        foreach (self::THRESHOLDS as $rating => $limit) {
            if ($co2 <= $limit) {
                return $rating;
            }
        }

        return 'E';
    }

    public function getMaterials(ProductInterface $product): array
    {
        $value = (string) $product->getData('material');
        if ($value === '') {
            return [];
        }

        $labels = [];
        foreach (explode(',', $value) as $optionId) {
            $label = $product->getResource()->getAttribute('material')->getSource()->getOptionText($optionId);
            if ($label) {
                $labels[] = html_entity_decode((string) $label, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        return $labels;
    }

    private function getCo2PerKg(array $materials): float
    {
        if (!$materials) {
            return self::DEFAULT_CO2_PER_KG;
        }

        $factors = array_map(
            static fn (string $m): float => self::MATERIAL_CO2_PER_KG[mb_strtolower($m)] ?? self::DEFAULT_CO2_PER_KG,
            $materials
        );

        return array_sum($factors) / count($factors);
    }
}
