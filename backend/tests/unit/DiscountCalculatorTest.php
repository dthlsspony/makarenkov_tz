<?php

declare(strict_types=1);

namespace app\tests\unit;

use app\tests\support\ServiceFactory;
use PHPUnit\Framework\TestCase;

final class DiscountCalculatorTest extends TestCase
{
    private function percent(string $productId, bool $registered = false, string $now = ServiceFactory::DEFAULT_NOW): int
    {
        $catalog = ServiceFactory::catalog();
        $product = $catalog->getProduct($productId);

        return ServiceFactory::discounts($catalog, ServiceFactory::clock($now))
            ->lineDiscount($product, $registered)['percent'];
    }

    public function testGuestWithoutApplicablePromoGetsNoDiscount(): void
    {
        // Кепка лежит в категории «Мерч», у которой акции нет
        $this->assertSame(0, $this->percent('cap-1'));
        $this->assertSame([], ServiceFactory::discounts()
            ->lineDiscount(ServiceFactory::catalog()->getProduct('cap-1'), false)['reasons']);
    }

    public function testRegisteredBuyerGetsFivePercent(): void
    {
        $result = ServiceFactory::discounts()
            ->lineDiscount(ServiceFactory::catalog()->getProduct('cap-1'), true);

        $this->assertSame(5, $result['percent']);
        $this->assertCount(1, $result['reasons']);
    }

    public function testCategoryPromoReachesNestedCategories(): void
    {
        // Протеины: своя акция 10% и родительская у «Спортивного питания» 5% → max = 10%
        $this->assertSame(10, $this->percent('whey-1'));
    }

    public function testPromosOfDifferentCategoriesAreNotSummed(): void
    {
        // BCAA лежит в «Спортивном питании» (5%) и «Протеинах» (10%) → берётся максимальная
        $this->assertSame(10, $this->percent('bcaa-1'));
    }

    public function testHiddenCategoryPromoDoesNotAct(): void
    {
        // «Витамины» скрыты: их 15% не действуют, но родительская 5% — действуют
        $this->assertSame(5, $this->percent('vitamin-d3'));
    }

    public function testPromoOnlyActsOnItsDates(): void
    {
        // Акция футболок 20% действует с 05.12 по 20.12 включительно
        $this->assertSame(0, $this->percent('tshirt-black', now: '2026-12-04 23:59:59'));
        $this->assertSame(20, $this->percent('tshirt-black', now: '2026-12-05 00:00:00'));
        $this->assertSame(20, $this->percent('tshirt-black', now: '2026-12-20 23:59:59'));
        $this->assertSame(0, $this->percent('tshirt-black', now: '2026-12-21 00:00:00'));
    }

    public function testRegisteredAndCategoryPromoSumUpIntoLinePercent(): void
    {
        $this->assertSame(15, $this->percent('whey-1', registered: true));
    }
}
