<?php

namespace app\models;

use app\domain\Product;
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
 * Любая ошибка валидации (в том числе неизвестный товар) — 422.
 */
final class CartCalculateForm extends Model
{
    public const MAX_QTY = 999;

    /** @var array<int, array<string, mixed>> */
    public array $items = [];
    public bool $registered = false;
    public ?string $promoCode = null;
    public string $delivery = GiftDeliveryCalculator::DELIVERY_REGULAR;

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
        return [
            ['items', 'required', 'message' => 'Не переданы товары корзины (items)'],
            ['items', 'validateItems'],
            ['registered', 'boolean'],
            ['promoCode', 'string', 'max' => 100],
            ['delivery', 'default', 'value' => GiftDeliveryCalculator::DELIVERY_REGULAR],
            ['delivery', 'in', 'range' => [
                GiftDeliveryCalculator::DELIVERY_REGULAR,
                GiftDeliveryCalculator::DELIVERY_EXPRESS,
            ], 'message' => 'Тип доставки должен быть «regular» или «express»'],
        ];
    }

    public function validateItems(string $attribute): void
    {
        if (!is_array($this->items)) {
            $this->addError($attribute, 'items должен быть массивом');
            return;
        }

        if ($this->items === []) {
            $this->addError($attribute, 'Корзина пуста');
            return;
        }

        foreach ($this->items as $index => $row) {
            $label = sprintf('items[%s]', $index);

            if (!is_array($row) || !isset($row['productId'])) {
                $this->addError($attribute, "$label: не указан productId");
                continue;
            }

            if ($this->catalog->getProduct((string) $row['productId']) === null) {
                $this->addError($attribute, "$label: товар «{$row['productId']}» не найден");
            }

            $qty = $row['qty'] ?? null;
            if (!is_int($qty) && !ctype_digit((string) $qty)) {
                $this->addError($attribute, "$label: qty должен быть целым числом");
                continue;
            }
            $qty = (int) $qty;
            if ($qty < 1 || $qty > self::MAX_QTY) {
                $this->addError($attribute, "$label: qty должен быть от 1 до " . self::MAX_QTY);
            }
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
            promoCode: $this->promoCode === null ? null : trim($this->promoCode),
            deliveryType: $this->delivery,
        );
    }
}
