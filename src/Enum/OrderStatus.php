<?php

namespace App\Enum;

/**
 * FASE 05: OrderStatus - Enum para estados de pedido
 *
 * ✅ VENTAJAS:
 * - Valores tipo-seguro
 * - Autocompletado en IDE
 * - Previene errores de typo
 * - Documentación clara de estados posibles
 */
enum OrderStatus: string
{
    case PENDING = 'pending';
    case CANCELLED = 'cancelled';
    case SHIPPED = 'shipped';
    case DELIVERED = 'delivered';

    /**
     * Verifica si el pedido puede ser cancelado
     */
    public function canBeCancelled(): bool
    {
        return match($this) {
            self::PENDING => true,
            self::CANCELLED, self::SHIPPED, self::DELIVERED => false,
        };
    }

    /**
     * Verifica si el pedido está cancelado
     */
    public function isCancelled(): bool
    {
        return $this === self::CANCELLED;
    }

    /**
     * Verifica si el pedido está activo
     */
    public function isActive(): bool
    {
        return !$this->isCancelled();
    }
}
