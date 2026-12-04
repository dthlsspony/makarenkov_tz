<?php

declare(strict_types=1);

namespace app\tests\models;

use app\models\CartCalculateForm;
use app\tests\support\ServiceFactory;
use PHPUnit\Framework\TestCase;

final class CartCalculateFormTest extends TestCase
{
    private function form(array $body): CartCalculateForm
    {
        return new CartCalculateForm(ServiceFactory::catalog(), $body);
    }

    public function testValidBodyLoadsAndResolvesProducts(): void
    {
        $form = $this->form([
            'items' => [['productId' => 'whey-1', 'qty' => 2]],
            'registered' => true,
            'promoCode' => '  winter15  ',
            'delivery' => 'express',
        ]);

        $this->assertTrue($form->validate());

        $request = $form->toCartRequest();
        $this->assertSame('whey-1', $request->lines[0]['product']->id);
        $this->assertSame(2, $request->lines[0]['qty']);
        $this->assertTrue($request->registered);
        $this->assertSame('winter15', $request->promoCode); // trim без изменения регистра
        $this->assertSame('express', $request->deliveryType);
    }

    public function testDefaults(): void
    {
        $form = $this->form([
            'items' => [['productId' => 'cap-1', 'qty' => 1]],
        ]);

        $this->assertTrue($form->validate());
        $request = $form->toCartRequest();
        $this->assertFalse($request->registered);
        $this->assertNull($request->promoCode);
        $this->assertSame('regular', $request->deliveryType);
    }

    public function testEmptyItemsIsInvalid(): void
    {
        $form = $this->form([]);
        $this->assertFalse($form->validate());
        $this->assertArrayHasKey('items', $form->getErrors());
    }

    public function testUnknownProductIsInvalid(): void
    {
        $form = $this->form([
            'items' => [['productId' => 'ghost', 'qty' => 1]],
        ]);

        $this->assertFalse($form->validate());
        $this->assertStringContainsString('не найден', implode(' ', $form->getErrors('items')));
    }

    public function testQtyBounds(): void
    {
        $base = ['productId' => 'cap-1'];

        foreach ([0, -1, 1000, 'abc'] as $qty) {
            $form = $this->form(['items' => [array_merge($base, ['qty' => $qty])]]);
            $this->assertFalse($form->validate(), "qty=$qty должен не проходить валидацию");
        }

        $form = $this->form(['items' => [['productId' => 'cap-1', 'qty' => 1]]]);
        $this->assertTrue($form->validate());
    }

    public function testWrongDeliveryTypeIsInvalid(): void
    {
        $form = $this->form([
            'items' => [['productId' => 'cap-1', 'qty' => 1]],
            'delivery' => 'pizza',
        ]);

        $this->assertFalse($form->validate());
        $this->assertArrayHasKey('delivery', $form->getErrors());
    }
}
