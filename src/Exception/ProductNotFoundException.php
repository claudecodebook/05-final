<?php

namespace App\Exception;

/**
 * FASE 05: ProductNotFoundException
 *
 * Se lanza cuando se intenta acceder a un producto que no existe
 */
class ProductNotFoundException extends DomainException
{
    public static function withId(int $productId): self
    {
        return new self("Product with ID {$productId} not found");
    }
}
