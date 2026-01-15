<?php

namespace App\Exception;

/**
 * FASE 05: InsufficientStockException
 *
 * Se lanza cuando no hay suficiente stock para un producto
 */
class InsufficientStockException extends DomainException
{
    public static function forProduct(string $productName, int $requested, int $available): self
    {
        return new self(
            "Insufficient stock for product '{$productName}'. Requested: {$requested}, Available: {$available}"
        );
    }
}
