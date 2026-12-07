<?php

declare(strict_types=1);

namespace app\tests\models;

use app\models\CartCalculateForm;
use app\tests\support\ServiceFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CartCalculateFormTest extends TestCase
{
    /**
     * @param array<string, mixed> $body
     */
    private function form(array $body): CartCalculateForm
    {
        return new CartCalculateForm(ServiceFactory::catalog(), $body);
    }

    /**
     * @param string $attribute
     */
    private function errorsText(CartCalculateForm $form, string $attribute): string
    {
        /** @var array<string> $errors */
        $errors = $form->getErrors($attribute);

        return implode(' ', $errors);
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
        $this->assertStringContainsString('не найден', $this->errorsText($form, 'items'));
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

    /**
     * Ревью: неверный тип поля должен давать ошибку валидации, а не TypeError.
     *
     * @param array<string, mixed> $body
     * @param string $expectedField
     */
    #[DataProvider('invalidTypesProvider')]
    public function testWrongFieldTypesAreValidationErrors(array $body, string $expectedField): void
    {
        $form = $this->form($body);

        $this->assertFalse($form->validate());
        $this->assertArrayHasKey($expectedField, $form->getErrors());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidTypesProvider(): array
    {
        return [
            'items не массив' => [['items' => 'not-an-array'], 'items'],
            'items null' => [['items' => null], 'items'],
            'registered строка "false"' => [['items' => [['productId' => 'cap-1', 'qty' => 1]], 'registered' => 'false'], 'registered'],
            'promoCode массив' => [['items' => [['productId' => 'cap-1', 'qty' => 1]], 'promoCode' => []], 'promoCode'],
            'delivery массив' => [['items' => [['productId' => 'cap-1', 'qty' => 1]], 'delivery' => []], 'delivery'],
            'productId массив' => [['items' => [['productId' => [], 'qty' => 1]]], 'items'],
        ];
    }

    public function testQtyEdgeTypesAreRejected(): void
    {
        $cases = [
            'qty true' => true,
            'qty дробное' => 5.5,
            'qty отрицательная строка' => '-5',
            'qty пустая строка' => '',
            'qty ноль' => 0,
            'qty за максимумом' => 1000,
        ];

        foreach ($cases as $name => $qty) {
            $form = $this->form(['items' => [['productId' => 'cap-1', 'qty' => $qty]]]);
            $this->assertFalse($form->validate(), "$name должен не проходить валидацию");
            $this->assertStringContainsString(
                'qty должен быть целым числом от 1 до 999',
                $this->errorsText($form, 'items'),
                $name,
            );
        }
    }

    public function testItemsOverLimitIsInvalid(): void
    {
        $items = [];
        for ($i = 0; $i < 101; $i++) {
            $items[] = ['productId' => 'cap-1', 'qty' => 1];
        }

        $form = $this->form(['items' => $items]);

        $this->assertFalse($form->validate());
        $this->assertStringContainsString('100 позиций', $this->errorsText($form, 'items'));
    }
}
