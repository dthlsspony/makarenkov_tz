<?php

namespace app\models;

use app\services\CatalogRepository;
use app\services\CartRequest;
use app\services\GiftDeliveryCalculator;
use yii\base\Model;

/**
 * Валидация запроса POST api/cart/calculate.
 *
 * Формат тела:
 * {
 *   "items": [{"productId": "whey-1", "qty": 2}],
 *   "registered": true,
 *   "promoCode": "WINTER15",
 *   "delivery": "regular" | "express"
 * }
 *
 * Поля объявлены без типов: тело запроса приходит как есть, и неверный
 * тип (строка вместо массива и т.п.) должен превратиться в ошибку 422,
 * а не в TypeError до валидации. Типы проверяют валидаторы ниже.
 *
 * Любая ошибка валидации (в том числе неизвестный товар) — 422.
 */
final class CartCalculateForm extends Model
{
    public const MAX_QTY = 999;
    public const MAX_ITEMS = 100;

    /** @var mixed */
    public $items = [];

    /** @var mixed */
    public $registered = false;

    /** @var mixed */
    public $promoCode = null;

    /** @var mixed */
    public $delivery = GiftDeliveryCalculator::DELIVERY_REGULAR;

    public function __construct(
        private readonly CatalogRepository $catalog,
        array $config = [],
    ) {
        parent::__construct($config);
    }

    public function formName(): string
    {
        return ''; // принимать тело запроса без префикса модели
    }

    public function rules(): array
    {
        // skipOnEmpty = false: inline-валидаторы обязаны отрабатывать и на
        // пустых значениях ([] → «Корзина пуста», null → «promoCode должен
        // быть строкой» при явной ошибке типа и т.п.).
        return [
            ['items', 'validateItems', 'skipOnEmpty' => false],
            ['registered', 'validateRegistered', 'skipOnEmpty' => false],
            ['promoCode', 'validatePromoCode', 'skipOnEmpty' => false],
            ['delivery', 'validateDelivery', 'skipOnEmpty' => false],
        ];
    }

    public function validateItems(string $attribute): void
    {
        if (!is_array($this->items)) {
            $this->addError($attribute, 'items должен быть массивом товаров');
            return;
        }

        if ($this->items === []) {
            $this->addError($attribute, 'Корзина пуста');
            return;
        }

        if (count($this->items) > self::MAX_ITEMS) {
            $this->addError($attribute, 'В корзине не может быть больше ' . self::MAX_ITEMS . ' позиций');
            return;
        }

        foreach ($this->items as $index => $row) {
            $label = sprintf('items[%s]', $index);

            if (!is_array($row)) {
                $this->addError($attribute, "$label: строка корзины должна быть объектом");
                continue;
            }

            $productId = $row['productId'] ?? null;
            if (!is_string($productId) || trim($productId) === '') {
                $this->addError($attribute, "$label: productId должен быть непустой строкой");
                continue;
            }

            if ($this->catalog->getProduct($productId) === null) {
                $this->addError($attribute, "$label: товар «{$productId}» не найден");
                continue;
            }

            if (!$this->isValidQty($row['qty'] ?? null)) {
                $this->addError($attribute, "$label: qty должен быть целым числом от 1 до " . self::MAX_QTY);
            }
        }
    }

    private function isValidQty(mixed $qty): bool
    {
        // true/false и дробные числа не проходят; строка — только из цифр
        if (is_bool($qty) || is_float($qty)) {
            return false;
        }
        if (is_string($qty) && !ctype_digit($qty)) {
            return false;
        }

        $qty = (int) $qty;

        return $qty >= 1 && $qty <= self::MAX_QTY;
    }

    public function validateRegistered(string $attribute): void
    {
        if (!is_bool($this->registered)) {
            $this->addError($attribute, 'registered должен быть true или false');
        }
    }

    public function validatePromoCode(string $attribute): void
    {
        if ($this->promoCode !== null && !is_string($this->promoCode)) {
            $this->addError($attribute, 'promoCode должен быть строкой');
        }
    }

    public function validateDelivery(string $attribute): void
    {
        $allowed = [
            GiftDeliveryCalculator::DELIVERY_REGULAR,
            GiftDeliveryCalculator::DELIVERY_EXPRESS,
        ];

        if (!is_string($this->delivery) || !in_array($this->delivery, $allowed, true)) {
            $this->addError($attribute, 'Тип доставки должен быть «regular» или «express»');
        }
    }

    /**
     * Собирает запрос к CartCalculator. Вызывать только после успешной валидации.
     */
    public function toCartRequest(): CartRequest
    {
        $lines = [];
        foreach ($this->items as $row) {
            $product = $this->catalog->getProduct((string) $row['productId']);
            if ($product === null) {
                throw new \LogicException('toCartRequest() вызван до валидации: неизвестный товар');
            }
            $lines[] = ['product' => $product, 'qty' => (int) $row['qty']];
        }

        return new CartRequest(
            lines: $lines,
            registered: $this->registered,
            promoCode: is_string($this->promoCode) ? trim($this->promoCode) : null,
            deliveryType: $this->delivery,
        );
    }
}
