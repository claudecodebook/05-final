<?php

namespace App\Exception;

/**
 * FASE 05: InvalidShippingTypeException
 *
 * Se lanza cuando el tipo de envío no es válido
 */
class InvalidShippingTypeException extends DomainException
{
    public static function withType(string $shippingType): self
    {
        return new self(
            "Invalid shipping_type '{$shippingType}'. Use: standard or express"
        );
    }
}
