<?php

namespace App\Exception;

/**
 * FASE 05: OrderNotFoundException
 *
 * Se lanza cuando se intenta acceder a un pedido que no existe
 */
class OrderNotFoundException extends DomainException
{
    public static function withId(int $orderId): self
    {
        return new self("Order with ID {$orderId} not found");
    }
}
