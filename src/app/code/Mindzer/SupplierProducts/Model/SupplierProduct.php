<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model;

/**
 * One product as delivered by the supplier API, after normalisation.
 * Not a Magento catalog product: it is never saved to the database.
 *
 * Whether the special price is active is worked out against the current time.
 */
final class SupplierProduct
{
    /**
     * @param array<string,string> $names language code => name ("default" when the API sends plain text)
     */
    public function __construct(
        private readonly ?string $sku,
        private readonly array $names,
        private readonly ?float $price,
        private readonly ?string $currency,
        private readonly ?float $specialPrice = null,
        private readonly ?int $specialFrom = null,
        private readonly ?int $specialTo = null,
        private readonly ?bool $inStock = null,
        private readonly ?float $taxRate = null
    ) {
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    /**
     * Name in the requested language, else English, else the first one the API sent.
     */
    public function getName(?string $language = null): string
    {
        if ($language !== null && isset($this->names[$language])) {
            return $this->names[$language];
        }

        return $this->names['en'] ?? $this->names['default'] ?? (string)(reset($this->names) ?: $this->sku);
    }

    public function getNames(): array
    {
        return $this->names;
    }

    /** Regular price. */
    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function getSpecialPrice(): ?float
    {
        return $this->specialPrice;
    }

    public function getSpecialFrom(): ?int
    {
        return $this->specialFrom;
    }

    public function getSpecialTo(): ?int
    {
        return $this->specialTo;
    }

    /**
     * Special price applies when it is lower than the regular price and $now is inside
     * [special_from, special_to). A missing date means "no limit on that side".
     */
    public function isSpecialActive(?int $now = null): bool
    {
        $now ??= time();

        return $this->specialPrice !== null
            && ($this->price === null || $this->specialPrice < $this->price)
            && ($this->specialFrom === null || $now >= $this->specialFrom)
            && ($this->specialTo === null || $now < $this->specialTo);
    }

    /** The price a shopper pays right now: special price when active, else regular. */
    public function getFinalPrice(?int $now = null): ?float
    {
        return $this->isSpecialActive($now) ? $this->specialPrice : $this->price;
    }

    public function isInStock(): ?bool
    {
        return $this->inStock;
    }

    public function getTaxRate(): ?float
    {
        return $this->taxRate;
    }
}
