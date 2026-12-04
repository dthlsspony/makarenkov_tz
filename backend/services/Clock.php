<?php

namespace app\services;

/**
 * Источник текущего времени. Магазин живёт по московскому времени,
 * поэтому реализации обязаны возвращать время в Europe/Moscow.
 */
interface Clock
{
    public function now(): \DateTimeImmutable;
}
