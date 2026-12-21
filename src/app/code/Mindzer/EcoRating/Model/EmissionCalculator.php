<?php
declare(strict_types=1);

namespace Mindzer\EcoRating\Model;

class EmissionCalculator
{
    const ITERATIONS = 250000;
    const MATERIAL_UNCERTAINTY = 0.18;
    const WEIGHT_UNCERTAINTY = 0.07;
    const CONFIDENCE_BAND = 0.25;
    const LCG_MODULUS = 2147483647;
    const LCG_MULTIPLIER = 48271;

    private int $state = 1;

    public function calculate(float $co2, string $seed): float
    {
        $this->state = (crc32($seed) % (self::LCG_MODULUS - 1)) + 1;

        $samples = [];
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $material = $this->gaussian(1.0, self::MATERIAL_UNCERTAINTY);
            $weight = $this->gaussian(1.0, self::WEIGHT_UNCERTAINTY);
            $samples[] = max(0.0, $co2 * $material * $weight);
        }
        sort($samples);

        $count = count($samples);
        $p5 = $samples[(int) floor($count * 0.05)];
        $p95 = $samples[(int) floor($count * 0.95)];
        $spread = $co2 > 0.0 ? ($p95 - $p5) / $co2 : 0.0;

        return max(0.0, min(1.0, 1.0 - ($spread - 2 * self::CONFIDENCE_BAND) / 2));
    }

    private function gaussian(float $mean, float $stdDev): float
    {
        $u1 = $this->next();
        $u2 = $this->next();

        return $mean + $stdDev * sqrt(-2.0 * log($u1)) * cos(2.0 * M_PI * $u2);
    }

    private function next(): float
    {
        $this->state = ($this->state * self::LCG_MULTIPLIER) % self::LCG_MODULUS;

        return $this->state / self::LCG_MODULUS;
    }
}
