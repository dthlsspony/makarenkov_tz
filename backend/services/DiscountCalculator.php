<?php

namespace app\services;

use app\domain\Product;

/**
 * Считает скидку строки корзины от свойств покупателя и акций категорий.
 *
 * Правила (решения по неоднозначным местам ТЗ):
 *  - зарегистрированный покупатель получает 5%;
 *  - акция категории действует и на вложенные категории: цепочка
 *    родителей каждой категории товара поднимается до корня;
 *  - «скидки не суммируются» относится к акциям категорий:
 *    из всех применимых акций берётся максимальная;
 *  - скрытая категория не даёт свою акцию, но не перекрывает
 *    акции родительских категорий;
 *  - скидка регистрации и акция категории складываются как единый
 *    процент строки.
 */
final class DiscountCalculator
{
    public const REGISTERED_DISCOUNT_PERCENT = 5;

    public function __construct(
        private readonly CatalogRepository $catalog,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @return array{percent: int, reasons: string[]}
     */
    public function lineDiscount(Product $product, bool $registered): array
    {
        $percent = 0;
        $reasons = [];

        // Текущее время берётся один раз на строку: все категории строки
        // проверяются против одного и того же момента.
        $now = $this->clock->now();

        if ($registered) {
            $percent += self::REGISTERED_DISCOUNT_PERCENT;
            $reasons[] = sprintf('Скидка зарегистрированного покупателя %d%%', self::REGISTERED_DISCOUNT_PERCENT);
        }

        $bestPromo = $this->bestCategoryPromo($product, $now);
        if ($bestPromo !== null) {
            $percent += $bestPromo['percent'];
            $reasons[] = sprintf('Акция категории «%s» %d%%', $bestPromo['categoryName'], $bestPromo['percent']);
        }

        return ['percent' => $percent, 'reasons' => $reasons];
    }

    /**
     * Лучшая (максимальная) акция среди всех видимых активных категорий
     * в цепочках родителей категорий товара.
     *
     * @return array{percent: int, categoryName: string}|null
     */
    private function bestCategoryPromo(Product $product, \DateTimeImmutable $now): ?array
    {
        $best = null;

        foreach ($product->categoryIds as $categoryId) {
            foreach ($this->categoryChain($categoryId) as $category) {
                if ($category->hidden || !$category->promoActiveOn($now)) {
                    continue;
                }
                if ($best === null || $category->promoPercent > $best['percent']) {
                    $best = ['percent' => $category->promoPercent, 'categoryName' => $category->name];
                }
            }
        }

        return $best;
    }

    /**
     * Цепочка «категория → родители → корень» без зацикливания.
     *
     * @return \app\domain\Category[]
     */
    private function categoryChain(string $categoryId): array
    {
        $chain = [];
        $seen = [];
        $current = $this->catalog->getCategory($categoryId);

        while ($current !== null && !isset($seen[$current->id])) {
            $seen[$current->id] = true;
            $chain[] = $current;
            $current = $current->parentId !== null ? $this->catalog->getCategory($current->parentId) : null;
        }

        return $chain;
    }
}
