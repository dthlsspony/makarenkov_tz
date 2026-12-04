<?php

declare(strict_types=1);

namespace app\tests\unit;

use app\tests\support\ServiceFactory;
use PHPUnit\Framework\TestCase;

final class GiftDeliveryCalculatorTest extends TestCase
{
    /** @return array{gift: ?object, deliveryType: string, deliveryPrice: int, deliveryFree: bool} */
    private function resolve(int $goodsTotal, string $deliveryType = 'regular'): array
    {
        return ServiceFactory::giftDelivery()->resolve($goodsTotal, $deliveryType);
    }

    public function testBelowAllThresholds(): void
    {
        $result = $this->resolve(3999);

        $this->assertNull($result['gift']);
        $this->assertFalse($result['deliveryFree']);
        $this->assertSame(300, $result['deliveryPrice']);
    }

    public function testFreeDeliveryStartsInclusively(): void
    {
        // 4000 ₽ — порог бесплатной доставки, граница включена
        $result = $this->resolve(4000);
        $this->assertTrue($result['deliveryFree']);
        $this->assertSame(0, $result['deliveryPrice']);

        $this->assertFalse($this->resolve(3999)['deliveryFree']);
    }

    public function testGiftStartsInclusively(): void
    {
        $this->assertNull($this->resolve(4999)['gift']);

        $gift = $this->resolve(5000)['gift'];
        $this->assertNotNull($gift);
        $this->assertSame('shaker-1', $gift->id);
    }

    public function testExpressDeliveryIsNeverFree(): void
    {
        $result = $this->resolve(100000, 'express');

        $this->assertFalse($result['deliveryFree']);
        $this->assertSame(600, $result['deliveryPrice']);
    }

    public function testGiftIsGivenEvenWithExpressDelivery(): void
    {
        $result = $this->resolve(5000, 'express');

        $this->assertNotNull($result['gift']);
        $this->assertSame(600, $result['deliveryPrice']);
    }
}
