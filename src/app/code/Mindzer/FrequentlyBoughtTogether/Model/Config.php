<?php

declare(strict_types=1);

namespace Mindzer\FrequentlyBoughtTogether\Model;

class Config
{
    public const HARD_LIMIT = 3;

    public function isEnabled(): bool
    {
        return true;
    }

    public function getMaxItems(): int
    {
        return self::HARD_LIMIT;
    }
}