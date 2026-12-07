<?php

declare(strict_types=1);

namespace app\tests\unit;

use app\tests\support\ServiceFactory;
use PHPUnit\Framework\TestCase;

final class PaymentSplitterTest extends TestCase
{
    public function testDeliveryIsAddedToLargestPayment(): void
    {
        $payments = ServiceFactory::payments()->split(
            ['nutrition' => 1000, 'merch' => 2000],
            [],
            300,
        );

        $this->assertSame(
            [['legalEntity' => 'ООО «СпортПит»', 'amount' => 1000], ['legalEntity' => 'ООО «СпортМерч»', 'amount' => 2300]],
            $payments,
        );
    }

    public function testPaymentsSumEqualsGoodsTotalPlusDelivery(): void
    {
        $payments = ServiceFactory::payments()->split(
            ['nutrition' => 1000, 'merch' => 600],
            ['nutrition' => 150, 'merch' => 90],
            300,
        );

        $sum = array_sum(array_column($payments, 'amount'));
        $this->assertSame(1000 + 600 - 150 - 90 + 300, $sum);
        $this->assertSame(1150, $payments[0]['amount']); // 850 + доставка 300 (больший платёж)
        $this->assertSame(510, $payments[1]['amount']);
    }

    public function testDeliveryOnTieGoesToNutrition(): void
    {
        $payments = ServiceFactory::payments()->split(
            ['nutrition' => 500, 'merch' => 500],
            [],
            300,
        );

        $this->assertSame(800, $payments[0]['amount']);
        $this->assertSame(500, $payments[1]['amount']);
    }

    public function testDeliveryOnTieDoesNotDependOnCartOrder(): void
    {
        // Ревью: тай-брейк не должен зависеть от порядка товаров в запросе.
        // При равенстве доставка всегда «СпортПиту» (nutrition).
        $payments = ServiceFactory::payments()->split(
            ['merch' => 500, 'nutrition' => 500],
            [],
            300,
        );

        $amounts = array_column($payments, 'amount', 'legalEntity');
        $this->assertSame(800, $amounts['ООО «СпортПит»']);
        $this->assertSame(500, $amounts['ООО «СпортМерч»']);
    }

    public function testCustomerExampleFromClarifications(): void
    {
        // Пример из уточнений заказчика (07.12.2026): после скидок у первого
        // юрлица 800 ₽, у второго 200 ₽, доставка бесплатная -> платежи 800 и 200.
        $payments = ServiceFactory::payments()->split(
            ['nutrition' => 800, 'merch' => 200],
            [],
            0,
        );

        $this->assertSame([
            ['legalEntity' => 'ООО «СпортПит»', 'amount' => 800],
            ['legalEntity' => 'ООО «СпортМерч»', 'amount' => 200],
        ], $payments);
    }

    public function testFreeDeliveryChangesNoPayment(): void
    {
        $payments = ServiceFactory::payments()->split(
            ['nutrition' => 800],
            [],
            0,
        );

        $this->assertSame(800, $payments[0]['amount']);
    }
}
