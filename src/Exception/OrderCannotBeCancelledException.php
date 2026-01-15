<?php

namespace App\Exception;

/**
 * FASE 05: OrderCannotBeCancelledException
 *
 * Se lanza cuando un pedido no puede ser cancelado
 */
class OrderCannotBeCancelledException extends DomainException
{
    public static function alreadyCancelled(int $orderId): self
    {
        return new self("Order {$orderId} is already cancelled");
    }

    public static function alreadyShipped(int $orderId): self
    {
        return new self("Cannot cancel order {$orderId} that is already shipped or delivered");
    }
}
