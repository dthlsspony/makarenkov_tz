<?php

namespace app\services\exception;

/**
 * Промокод не может быть применён: не найден, не действует
 * или сумма заказа меньше минимальной.
 */
final class InvalidPromoException extends \RuntimeException
{
}
