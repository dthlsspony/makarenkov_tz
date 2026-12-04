<?php

declare(strict_types=1);

namespace app\tests\unit;

use app\services\CartRequest;
use app\tests\support\ServiceFactory;
use PHPUnit\Framework\TestCase;

/**
 * Интеграционный тест оркестратора на реальном каталоге
 * с фиксированной датой 2026-12-04 12:00 (МСК).
 */
final class CartCalculatorTest extends TestCase
{
    private function line(string $productId, int $qty): array
    {
        return ['product' => ServiceFactory::catalog()->getProduct($productId), 'qty' => $qty];
    }

    public function testGoldenCaseTwoEntitiesPromoGiftFreeDelivery(): void
    {
        // Протеин x2 (15%: 5% регистр. + 10% акция «Протеины») и кепка (5%),
        // промокод WINTER15, обычная доставка.
        $result = ServiceFactory::calculator()->calculate(new CartRequest(
            [
                $this->line('whey-1', 2),
                $this->line('cap-1', 1),
            ],
            registered: true,
            promoCode: 'WINTER15',
            deliveryType: 'regular',
        ));

        $this->assertSame(6888, $result->itemsTotal);          // 5948 + 940
        $this->assertSame(892 + 141, $result->promo['discount']); // 15% по каждому юрлицу
        $this->assertSame(5855, $result->goodsTotal);
        $this->assertSame('shaker-1', $result->gift->id);      // 5855 ≥ 5000 — подарок
        $this->assertTrue($result->deliveryFree);              // 5855 ≥ 4000 — доставка бесплатно
        $this->assertSame(0, $result->deliveryPrice);

        $this->assertSame(5056, $result->payments[0]['amount']); // 5948 − 892
        $this->assertSame(799, $result->payments[1]['amount']);  // 940 − 141
        $this->assertSame(5855, $result->total);
        $this->assertSame(5855, array_sum(array_column($result->payments, 'amount')));
    }

    public function testSmallGuestOrderWithoutBenefits(): void
    {
        // Гейнер 2799, акция «Спортивного питания» 5% → 2659, доставка платная
        $result = ServiceFactory::calculator()->calculate(new CartRequest(
            [$this->line('gainer-1', 1)],
            registered: false,
            promoCode: null,
            deliveryType: 'regular',
        ));

        $this->assertSame(2659, $result->goodsTotal);
        $this->assertNull($result->gift);
        $this->assertFalse($result->deliveryFree);
        $this->assertSame(300, $result->deliveryPrice);
        $this->assertSame(2959, $result->total);
    }

    public function testUnitDiscountRoundsPerUnitThenMultiplies(): void
    {
        // 3499 × 15% = 524.85 → 525 ₽ с единицы; строка = (3499 − 525) × 2
        $result = ServiceFactory::calculator()->calculate(new CartRequest(
            [$this->line('whey-1', 2)],
            registered: true,
            promoCode: null,
            deliveryType: 'regular',
        ));

        $item = $result->items[0];
        $this->assertSame(525, $item->unitDiscount);
        $this->assertSame(5948, $item->lineTotal);
    }

    public function testPromoSplitsBetweenEntitiesWithIndependentRounding(): void
    {
        // Витамин D3 (5% по акции родительской категории) и бутылка (0%):
        // промокод 15% делится на доли 15%×(сумма юрлица) с округлением
        // по каждому юрлицу: 118.5 → 119.
        $result = ServiceFactory::calculator()->calculate(new CartRequest(
            [
                $this->line('vitamin-d3', 1), // 690, 5% → 655 (unitDiscount round(34.5) = 35)
                $this->line('bottle-1', 1),   // 790, 0%  → 790
            ],
            registered: false,
            promoCode: 'WINTER15',
            deliveryType: 'regular',
        ));

        $this->assertSame(655, $result->items[0]->lineTotal);
        $this->assertSame(790, $result->items[1]->lineTotal);
        $this->assertSame(1445, $result->itemsTotal);
        // nutrition: round(655 × 15%) = round(98.25) = 98; merch: round(790 × 15%) = round(118.5) = 119
        $this->assertSame(217, $result->promo['discount']);
        $this->assertSame(1228, $result->goodsTotal);
        $this->assertSame(1228 + 300, $result->total);
    }

    public function testExpressKeepsDeliveryPriceButGivesGift(): void
    {
        $result = ServiceFactory::calculator()->calculate(new CartRequest(
            [$this->line('casein-1', 2)], // 2999 × 2 = 5998, акция протеинов 10% → 5398
            registered: false,
            promoCode: null,
            deliveryType: 'express',
        ));

        $this->assertSame(5398, $result->goodsTotal);
        $this->assertNotNull($result->gift);
        $this->assertFalse($result->deliveryFree);
        $this->assertSame(600, $result->deliveryPrice);
        $this->assertSame(5398 + 600, $result->total);
    }

    public function testResponseShapeHasAllSections(): void
    {
        $response = ServiceFactory::calculator()->calculate(new CartRequest(
            [$this->line('cap-1', 1)],
            registered: false,
            promoCode: null,
            deliveryType: 'regular',
        ))->toResponse();

        foreach (['items', 'itemsTotal', 'promo', 'goodsTotal', 'gift', 'delivery', 'payments', 'total'] as $key) {
            $this->assertArrayHasKey($key, $response);
        }
        foreach (['productId', 'name', 'qty', 'unitPrice', 'discountPercent', 'unitDiscount', 'lineTotal', 'discountReasons', 'legalEntity'] as $key) {
            $this->assertArrayHasKey($key, $response['items'][0]);
        }
        foreach (['type', 'price', 'free'] as $key) {
            $this->assertArrayHasKey($key, $response['delivery']);
        }
        foreach (['legalEntity', 'amount'] as $key) {
            $this->assertArrayHasKey($key, $response['payments'][0]);
        }
    }
}
