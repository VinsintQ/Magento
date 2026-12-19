<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Test\Unit\Model\Api;

use Mindzer\SupplierProducts\Model\Api\ResponseParser;
use PHPUnit\Framework\TestCase;

class ResponseParserTest extends TestCase
{
    private ResponseParser $parser;

    protected function setUp(): void
    {
        $this->parser = new ResponseParser();
    }

    public function testBareList(): void
    {
        $items = $this->parser->extractItems([['name' => 'A', 'price' => 10], ['name' => 'B', 'price' => '2.50']]);
        $this->assertCount(2, $items);
        $this->assertSame(2.5, $this->parser->normalize($items[1])->getPrice());
    }

    public function testWrappedAndNestedLists(): void
    {
        $this->assertCount(1, $this->parser->extractItems(['products' => [['name' => 'A']]]));
        $this->assertCount(1, $this->parser->extractItems(['data' => [['name' => 'A']]]));
        $this->assertCount(2, $this->parser->extractItems(['data' => ['items' => [['name' => 'A'], ['title' => 'B']]]]));
    }

    public function testKeyedById(): void
    {
        $items = $this->parser->extractItems(['A1' => ['name' => 'A'], 'A2' => ['name' => 'B']]);
        $this->assertCount(2, $items);
    }

    public function testEmptyListVersusUnknownShape(): void
    {
        $this->assertSame([], $this->parser->extractItems(['products' => []]));
        $this->assertNull($this->parser->extractItems(['error' => 'Unauthorized']));
    }

    public function testJsonApiAttributes(): void
    {
        $product = $this->parser->normalize(['id' => '7', 'attributes' => ['name' => 'Lamp', 'price' => 49.9]]);
        $this->assertSame('7', $product->getSku());
        $this->assertSame('Lamp', $product->getName());
        $this->assertSame(49.9, $product->getPrice());
    }

    /**
     * @dataProvider priceProvider
     */
    public function testPriceFormats(array $item, ?float $price, ?string $currency): void
    {
        $product = $this->parser->normalize(['name' => 'X'] + $item);
        $this->assertSame($price, $product->getPrice());
        $this->assertSame($currency, $product->getCurrency());
    }

    public static function priceProvider(): array
    {
        return [
            'int' => [['price' => 10], 10.0, null],
            'string' => [['price' => '19.99'], 19.99, null],
            'us thousands' => [['price' => '1,299.00'], 1299.0, null],
            'eu format' => [['price' => '1.299,50'], 1299.5, null],
            'decimal comma' => [['price' => '19,99'], 19.99, null],
            'symbol' => [['price' => '$19.99'], 19.99, 'USD'],
            'code in string' => [['price' => '12.000 BHD'], 12.0, 'BHD'],
            'object' => [['price' => ['amount' => 5.5, 'currency' => 'eur']], 5.5, 'EUR'],
            'item currency' => [['price' => 3, 'currency' => 'GBP'], 3.0, 'GBP'],
            'cents' => [['price_cents' => 1999, 'currency_code' => 'USD'], 19.99, 'USD'],
            'final price' => [['final_price' => '7'], 7.0, null],
            'missing' => [[], null, null],
            'garbage' => [['price' => 'n/a'], null, null],
        ];
    }

    public function testNameFallsBackToSku(): void
    {
        $this->assertSame('SKU-1', $this->parser->normalize(['sku' => 'SKU-1'])->getName('en'));
        $this->assertNull($this->parser->normalize(['price' => 1]));
    }

    public function testNextLinks(): void
    {
        $url = 'https://api.test/v1/products';
        $this->assertSame('https://api.test/v1/products?page=2',
            $this->parser->getNextPageUrl(['links' => ['next' => 'https://api.test/v1/products?page=2']], $url));
        $this->assertSame('https://api.test/v1/products?page=2',
            $this->parser->getNextPageUrl(['next' => '/v1/products?page=2'], $url));
        $this->assertSame('https://api.test/v1/products?page=2',
            $this->parser->getNextPageUrl(['next' => '?page=2'], $url));
        $this->assertNull($this->parser->getNextPageUrl(['links' => ['next' => null]], $url));
    }

    public function testPageCounters(): void
    {
        $url = 'https://api.test/v1/products?limit=20';
        $this->assertSame('https://api.test/v1/products?limit=20&page=2',
            $this->parser->getNextPageUrl(['meta' => ['current_page' => 1, 'last_page' => 3]], $url));
        $this->assertSame('https://api.test/v1/products?limit=20&page=4',
            $this->parser->getNextPageUrl(['page' => 3, 'total_pages' => 4, 'data' => []], $url));
        $this->assertNull($this->parser->getNextPageUrl(['meta' => ['current_page' => 3, 'last_page' => 3]], $url));
        $this->assertNull($this->parser->getNextPageUrl([['name' => 'A']], $url));
    }

    public function testReportedTotalAndHostCheck(): void
    {
        $this->assertSame(42, $this->parser->getReportedTotal(['meta' => ['total' => 42]]));
        $this->assertNull($this->parser->getReportedTotal([['name' => 'A']]));
        $this->assertTrue($this->parser->isSameHost('https://API.test/x?page=2', 'https://api.test/v1'));
        $this->assertFalse($this->parser->isSameHost('https://evil.test/x', 'https://api.test/v1'));
        $this->assertFalse($this->parser->isSameHost('http://api.test/x', 'https://api.test/v1'));
    }

    /**
     * Shape of the real supplier response (trimmed): response-level currency and tax,
     * translated names, special price with a date window, stock flag, page counters in meta.
     */
    private function supplierPayload(): array
    {
        return [
            'currency' => 'BHD',
            'tax' => '10',
            'products' => [
                [
                    'id' => 1001, 'sku' => 'MZ-TNT-001',
                    'name' => ['en' => 'Trail Dome Tent - Navy', 'ar' => 'خيمة قبة للمسارات - كحلي'],
                    'price' => 173.995, 'special_price' => 139.196,
                    'special_from' => '2026-11-16T00:00:00Z', 'special_to' => '2026-12-16T00:00:00Z',
                    'qty' => 64, 'is_in_stock' => true,
                ],
                [
                    'id' => 1004, 'sku' => 'MZ-SLP-001',
                    'name' => ['en' => 'Summit Down Bag - Forest Green', 'ar' => 'كيس نوم ريش القمة - أخضر غابي'],
                    'price' => 168.495, 'special_price' => null, 'special_from' => null, 'special_to' => null,
                    'qty' => 0, 'is_in_stock' => false,
                ],
            ],
            'meta' => ['page' => 1, 'per_page' => 20, 'total' => 30, 'total_pages' => 2],
        ];
    }

    public function testRealSupplierResponse(): void
    {
        $payload = $this->supplierPayload();
        $items = $this->parser->extractItems($payload);
        $currency = $this->parser->getDefaultCurrency($payload);
        $tax = $this->parser->getTaxRate($payload);
        $this->assertSame('BHD', $currency);
        $this->assertSame(10.0, $tax);
        $this->assertSame(30, $this->parser->getReportedTotal($payload));
        $this->assertSame('https://supplier-api.mindzerdev.click/v1/products?page=2',
            $this->parser->getNextPageUrl($payload, 'https://supplier-api.mindzerdev.click/v1/products'));

        $tent = $this->parser->normalize($items[0], $currency, $tax);
        $this->assertSame('MZ-TNT-001', $tent->getSku());
        $this->assertSame('Trail Dome Tent - Navy', $tent->getName('en'));
        $this->assertSame('خيمة قبة للمسارات - كحلي', $tent->getName('ar'));
        $this->assertSame('Trail Dome Tent - Navy', $tent->getName('fr'));
        $this->assertSame(173.995, $tent->getPrice());
        $this->assertSame('BHD', $tent->getCurrency());
        $this->assertSame(10.0, $tent->getTaxRate());
        $this->assertTrue($tent->isInStock());

        $bag = $this->parser->normalize($items[1], $currency, $tax);
        $this->assertFalse($bag->isInStock());
        $this->assertNull($bag->getSpecialPrice());
        $this->assertSame(168.495, $bag->getFinalPrice());
    }

    public function testSpecialPriceWindow(): void
    {
        $tent = $this->parser->normalize($this->supplierPayload()['products'][0], 'BHD');
        $before = strtotime('2026-11-15T23:59:59Z');
        $during = strtotime('2026-12-01T12:00:00Z');
        $end = strtotime('2026-12-16T00:00:00Z');
        $this->assertFalse($tent->isSpecialActive($before));
        $this->assertSame(173.995, $tent->getFinalPrice($before));
        $this->assertTrue($tent->isSpecialActive($during));
        $this->assertSame(139.196, $tent->getFinalPrice($during));
        $this->assertFalse($tent->isSpecialActive($end));

        // A "special" that is not lower than the regular price is ignored.
        $odd = $this->parser->normalize(['name' => 'X', 'price' => 10, 'special_price' => 12]);
        $this->assertFalse($odd->isSpecialActive());
    }

    public function testCacheRoundTrip(): void
    {
        $tent = $this->parser->normalize($this->supplierPayload()['products'][0], 'BHD', 10.0);
        $copy = \Mindzer\SupplierProducts\Model\SupplierProduct::fromArray(
            json_decode(json_encode($tent->toArray()), true)
        );
        $this->assertSame($tent->toArray(), $copy->toArray());
    }
}
