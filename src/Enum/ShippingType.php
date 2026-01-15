<?php

namespace App\Enum;

use App\Exception\InvalidShippingTypeException;

/**
 * FASE 05: ShippingType - Enum para tipos de envío
 *
 * ✅ VENTAJAS:
 * - Valores tipo-seguro
 * - Validación centralizada
 * - Fácil añadir nuevos tipos
 */
enum ShippingType: string
{
    case STANDARD = 'standard';
    case EXPRESS = 'express';

    /**
     * Crea un ShippingType desde string con validación
     *
     * @throws InvalidShippingTypeException Si el tipo no es válido
     */
    public static function fromString(string $type): self
    {
        return self::tryFrom($type)
            ?? throw InvalidShippingTypeException::withType($type);
    }

    /**
     * Obtiene todos los tipos disponibles
     *
     * @return string[]
     */
    public static function getAvailableTypes(): array
    {
        return array_map(fn(self $type) => $type->value, self::cases());
    }
}
