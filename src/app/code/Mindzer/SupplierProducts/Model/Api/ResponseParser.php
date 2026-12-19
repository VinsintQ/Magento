<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model\Api;

use Mindzer\SupplierProducts\Model\SupplierProduct;

/**
 * Turns the supplier's JSON into SupplierProduct objects.
 *
 * The API's response format is not documented, so this class accepts the usual shapes
 * instead of hard-coding one:
 *  - a bare list: [ {...}, {...} ]
 *  - a wrapped list: { "products"|"data"|"items"|"results": [ ... ] }, also nested one level
 *  - JSON:API items: { "id": .., "attributes": { "name": .., "price": .. } }
 *  - prices as numbers, numeric strings ("19.99", "1.299,00", "$19.99"),
 *    objects ({ "amount": 19.99, "currency": "USD" }) or cents ("price_cents": 1999)
 *  - pagination via a "next" link or page counters (current_page / last_page, page / total_pages)
 *
 * No Magento dependencies, so it can be unit tested in isolation.
 */
class ResponseParser
{
    private const LIST_KEYS = ['products', 'data', 'items', 'results', 'records', 'rows'];
    private const NAME_KEYS = ['name', 'title', 'product_name', 'productName', 'label'];
    private const SKU_KEYS = ['sku', 'id', 'code', 'product_id', 'productId', 'reference'];
    private const PRICE_KEYS = [
        'price', 'final_price', 'finalPrice', 'regular_price', 'regularPrice', 'unit_price', 'unitPrice',
    ];
    private const CENT_KEYS = ['price_cents', 'priceCents', 'price_in_cents'];
    private const PRICE_OBJECT_KEYS = ['amount', 'value', 'price', 'final', 'regular', 'current'];
    private const CURRENCY_KEYS = ['currency', 'currency_code', 'currencyCode'];
    private const CURRENCY_SYMBOLS = ['€' => 'EUR', '£' => 'GBP', '¥' => 'JPY', '$' => 'USD'];

    private const NEXT_LINK_PATHS = [
        ['links', 'next', 'href'],
        ['links', 'next'],
        ['_links', 'next', 'href'],
        ['next'],
        ['next_page_url'],
        ['nextPageUrl'],
        ['meta', 'next'],
        ['pagination', 'next'],
        ['pagination', 'next_page_url'],
        ['meta', 'pagination', 'links', 'next'],
    ];
    private const PAGINATION_PATHS = [['meta', 'pagination'], ['meta'], ['pagination'], []];
    private const CURRENT_PAGE_KEYS = ['current_page', 'currentPage', 'page'];
    private const LAST_PAGE_KEYS = ['last_page', 'lastPage', 'total_pages', 'totalPages', 'pages'];
    private const TOTAL_PATHS = [
        ['meta', 'pagination', 'total'], ['meta', 'total'], ['pagination', 'total'], ['total'], ['total_count'],
    ];

    /**
     * @return array[]|null Raw product items; [] when the API sent an empty list;
     *                      null when no product list could be found in the payload at all.
     */
    public function extractItems(array $payload): ?array
    {
        if (array_is_list($payload)) {
            return $this->onlyArrays($payload);
        }

        foreach (self::LIST_KEYS as $key) {
            if (!isset($payload[$key]) || !is_array($payload[$key])) {
                continue;
            }
            $value = $payload[$key];
            if (array_is_list($value)) {
                return $this->onlyArrays($value);
            }
            // e.g. { "data": { "products": [...] } }
            $nested = $this->extractItems($value);
            if ($nested !== null) {
                return $nested;
            }
        }

        // Keyed by id: { "A1": { "name": .. }, "A2": { "name": .. } }
        if ($payload !== [] && $this->allLookLikeProducts($payload)) {
            return array_values($payload);
        }

        return null;
    }

    /**
     * @param string|null $defaultCurrency currency given once for the whole response
     * @param float|null  $taxRate         tax percentage given once for the whole response
     * @return SupplierProduct|null null when the item has neither a name nor an identifier
     */
    public function normalize(array $item, ?string $defaultCurrency = null, ?float $taxRate = null): ?SupplierProduct
    {
        if (isset($item['attributes']) && is_array($item['attributes'])) {
            $item = array_merge($item, $item['attributes']);
        }

        $sku = $this->firstScalar($item, self::SKU_KEYS);
        $names = $this->extractNames($item);
        if ($names === [] && $sku === null) {
            return null;
        }
        if ($names === []) {
            $names = ['default' => $sku];
        }

        [$price, $currency] = $this->extractPrice($item);
        [$specialPrice] = array_key_exists('special_price', $item)
            ? $this->parsePriceValue($item['special_price'])
            : [null];

        $inStock = null;
        if (isset($item['is_in_stock']) && is_bool($item['is_in_stock'])) {
            $inStock = $item['is_in_stock'];
        } elseif (isset($item['qty']) && is_numeric($item['qty'])) {
            $inStock = (float)$item['qty'] > 0;
        }

        return new SupplierProduct(
            $sku,
            $names,
            $price,
            $currency ?? $defaultCurrency,
            $specialPrice,
            $this->parseDate($item['special_from'] ?? null),
            $this->parseDate($item['special_to'] ?? null),
            $inStock,
            $taxRate
        );
    }

    /**
     * Response-level currency, e.g. { "currency": "BHD", "products": [...] }.
     */
    public function getDefaultCurrency(array $payload): ?string
    {
        if (array_is_list($payload)) {
            return null;
        }

        return $this->extractCurrency($payload) ?? (is_array($payload['meta'] ?? null)
            ? $this->extractCurrency($payload['meta'])
            : null);
    }

    /**
     * Response-level tax percentage, e.g. { "tax": "10" }.
     */
    public function getTaxRate(array $payload): ?float
    {
        if (array_is_list($payload)) {
            return null;
        }
        foreach (['tax', 'tax_rate', 'taxRate', 'vat'] as $key) {
            if (isset($payload[$key]) && is_numeric($payload[$key])) {
                return (float)$payload[$key];
            }
        }

        return null;
    }

    /**
     * Name as plain text, or translated: { "en": "Tent", "ar": "خيمة" }.
     *
     * @return array<string,string>
     */
    private function extractNames(array $item): array
    {
        foreach (self::NAME_KEYS as $key) {
            $value = $item[$key] ?? null;
            if (is_scalar($value) && !is_bool($value) && trim((string)$value) !== '') {
                return ['default' => trim((string)$value)];
            }
            if (is_array($value) && !array_is_list($value)) {
                $names = [];
                foreach ($value as $lang => $text) {
                    if (is_scalar($text) && trim((string)$text) !== '') {
                        $names[strtolower((string)$lang)] = trim((string)$text);
                    }
                }
                if ($names !== []) {
                    return $names;
                }
            }
        }

        return [];
    }

    private function parseDate(mixed $value): ?int
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        $timestamp = strtotime($value);

        return $timestamp === false ? null : $timestamp;
    }

    public function getNextPageUrl(array $payload, string $currentUrl): ?string
    {
        if (array_is_list($payload)) {
            return null;
        }

        foreach (self::NEXT_LINK_PATHS as $path) {
            $value = $this->dig($payload, $path);
            if (is_string($value) && trim($value) !== '') {
                return $this->resolveUrl(trim($value), $currentUrl);
            }
        }

        foreach (self::PAGINATION_PATHS as $path) {
            $meta = $path === [] ? $payload : $this->dig($payload, $path);
            if (!is_array($meta)) {
                continue;
            }
            $current = $this->firstInt($meta, self::CURRENT_PAGE_KEYS);
            $last = $this->firstInt($meta, self::LAST_PAGE_KEYS);
            if ($current !== null && $last !== null) {
                return $current < $last ? $this->withQueryParam($currentUrl, 'page', $current + 1) : null;
            }
        }

        return null;
    }

    /**
     * Total number of products the API says exist, if it says so. Used to detect a truncated list.
     */
    public function getReportedTotal(array $payload): ?int
    {
        if (array_is_list($payload)) {
            return null;
        }
        foreach (self::TOTAL_PATHS as $path) {
            $value = $this->dig($payload, $path);
            if (is_int($value) || (is_string($value) && ctype_digit($value))) {
                return (int)$value;
            }
        }

        return null;
    }

    public function isSameHost(string $url, string $referenceUrl): bool
    {
        $a = parse_url($url);
        $b = parse_url($referenceUrl);

        return isset($a['host'], $b['host'])
            && strcasecmp($a['host'], $b['host']) === 0
            && ($a['scheme'] ?? '') === ($b['scheme'] ?? '')
            && ($a['port'] ?? null) === ($b['port'] ?? null);
    }

    public function parseNumber(string $value): ?float
    {
        $s = preg_replace('/[^\d,.\-]/', '', $value) ?? '';
        if (!preg_match('/\d/', $s)) {
            return null;
        }

        $lastComma = strrpos($s, ',');
        $lastDot = strrpos($s, '.');
        if ($lastComma !== false && $lastDot !== false) {
            // Whichever separator comes last is the decimal one: "1,299.00" or "1.299,00"
            $s = $lastComma > $lastDot
                ? str_replace(',', '.', str_replace('.', '', $s))
                : str_replace(',', '', $s);
        } elseif ($lastComma !== false) {
            // "1,299" (thousands) vs "19,99" (decimal comma)
            $s = preg_match('/^-?\d{1,3}(,\d{3})+$/', $s) ? str_replace(',', '', $s) : str_replace(',', '.', $s);
        } elseif (substr_count($s, '.') > 1) {
            $s = str_replace('.', '', $s); // "1.299.000"
        }

        return is_numeric($s) ? (float)$s : null;
    }

    /**
     * @return array{0: ?float, 1: ?string}
     */
    private function extractPrice(array $item): array
    {
        $itemCurrency = $this->extractCurrency($item);

        foreach (self::CENT_KEYS as $key) {
            if (isset($item[$key]) && is_numeric($item[$key])) {
                return [((float)$item[$key]) / 100, $itemCurrency];
            }
        }

        foreach (self::PRICE_KEYS as $key) {
            if (!array_key_exists($key, $item)) {
                continue;
            }
            [$price, $currency] = $this->parsePriceValue($item[$key]);
            if ($price !== null) {
                return [$price, $currency ?? $itemCurrency];
            }
        }

        return [null, $itemCurrency];
    }

    /**
     * @return array{0: ?float, 1: ?string}
     */
    private function parsePriceValue(mixed $value, int $depth = 0): array
    {
        if (is_int($value) || is_float($value)) {
            return [(float)$value, null];
        }
        if (is_string($value)) {
            return [$this->parseNumber($value), $this->detectCurrency($value)];
        }
        if (is_array($value) && $depth < 3) {
            $currency = $this->extractCurrency($value);
            foreach (self::PRICE_OBJECT_KEYS as $key) {
                if (array_key_exists($key, $value)) {
                    [$price, $innerCurrency] = $this->parsePriceValue($value[$key], $depth + 1);
                    if ($price !== null) {
                        return [$price, $innerCurrency ?? $currency];
                    }
                }
            }
        }

        return [null, null];
    }

    private function extractCurrency(array $data): ?string
    {
        $code = $this->firstScalar($data, self::CURRENCY_KEYS);
        if ($code !== null && preg_match('/^[A-Za-z]{3}$/', $code)) {
            return strtoupper($code);
        }

        return null;
    }

    private function detectCurrency(string $value): ?string
    {
        if (preg_match('/\b([A-Z]{3})\b/', $value, $m)) {
            return $m[1];
        }
        foreach (self::CURRENCY_SYMBOLS as $symbol => $code) {
            if (str_contains($value, $symbol)) {
                return $code;
            }
        }

        return null;
    }

    private function firstScalar(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_scalar($data[$key]) && !is_bool($data[$key])) {
                $value = trim((string)$data[$key]);
                if ($value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    private function firstInt(array $data, array $keys): ?int
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && (is_int($data[$key]) || (is_string($data[$key]) && ctype_digit($data[$key])))) {
                return (int)$data[$key];
            }
        }

        return null;
    }

    private function dig(array $data, array $path): mixed
    {
        foreach ($path as $key) {
            if (!is_array($data) || !array_key_exists($key, $data)) {
                return null;
            }
            $data = $data[$key];
        }

        return $data;
    }

    private function onlyArrays(array $list): array
    {
        return array_values(array_filter($list, 'is_array'));
    }

    private function allLookLikeProducts(array $payload): bool
    {
        foreach ($payload as $value) {
            if (!is_array($value)
                || ($this->extractNames($value) === []
                    && $this->extractNames(is_array($value['attributes'] ?? null) ? $value['attributes'] : []) === [])
            ) {
                return false;
            }
        }

        return true;
    }

    private function resolveUrl(string $url, string $currentUrl): string
    {
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        $parts = parse_url($currentUrl);
        $origin = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '')
            . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if (str_starts_with($url, '/')) {
            return $origin . $url;
        }
        $path = $parts['path'] ?? '/';
        if (str_starts_with($url, '?')) {
            return $origin . $path . $url;
        }

        return $origin . rtrim(dirname($path), '/') . '/' . $url;
    }

    private function withQueryParam(string $url, string $name, int $value): string
    {
        $parts = parse_url($url);
        $query = [];
        parse_str($parts['query'] ?? '', $query);
        $query[$name] = $value;

        return ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '')
            . (isset($parts['port']) ? ':' . $parts['port'] : '')
            . ($parts['path'] ?? '')
            . '?' . http_build_query($query);
    }
}
