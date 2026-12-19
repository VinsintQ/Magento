<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model;

/**
 * One product as delivered by the supplier API, after normalisation.
 * Not a Magento catalog product: it is never saved to the database.
 *
 * Time-dependent values (is the special price active?) are worked out when the page is
 * rendered, not when the API is called, so a cached list never shows an expired sale.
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

    public function toArray(): array
    {
        return [
            'sku' => $this->sku,
            'names' => $this->names,
            'price' => $this->price,
            'currency' => $this->currency,
            'special_price' => $this->specialPrice,
            'special_from' => $this->specialFrom,
            'special_to' => $this->specialTo,
            'in_stock' => $this->inStock,
            'tax_rate' => $this->taxRate,
        ];
    }

    public static function fromArray(array $data): self
    {
        $names = $data['names'] ?? (isset($data['name']) ? ['default' => (string)$data['name']] : []);

        return new self(
            isset($data['sku']) ? (string)$data['sku'] : null,
            is_array($names) ? array_map('strval', $names) : [],
            isset($data['price']) ? (float)$data['price'] : null,
            isset($data['currency']) ? (string)$data['currency'] : null,
            isset($data['special_price']) ? (float)$data['special_price'] : null,
            isset($data['special_from']) ? (int)$data['special_from'] : null,
            isset($data['special_to']) ? (int)$data['special_to'] : null,
            isset($data['in_stock']) ? (bool)$data['in_stock'] : null,
            isset($data['tax_rate']) ? (float)$data['tax_rate'] : null
        );
    }
}
