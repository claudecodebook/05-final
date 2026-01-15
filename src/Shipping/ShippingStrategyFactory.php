<?php

namespace App\Shipping;

use App\Config\ShippingConfig;

/**
 * FASE 05: ShippingStrategyFactory - Con Configuración Inyectada
 *
 * ✅ PATRÓN: Factory Pattern + Strategy Pattern + Dependency Injection
 *
 * PROPÓSITO:
 * - Selecciona la estrategia de envío apropiada según el tipo
 * - Centraliza la creación de estrategias
 * - Inyecta configuración en las estrategias
 * - Fácil añadir nuevas estrategias
 *
 * MEJORAS FASE 05:
 * - Inyecta ShippingConfig en el constructor
 * - Pasa configuración a las estrategias
 */
class ShippingStrategyFactory
{
    public function __construct(
        private readonly ShippingConfig $config
    ) {
    }
    /**
     * Crea la estrategia de envío apropiada
     *
     * @param string $shippingType Tipo: 'standard' o 'express'
     * @return ShippingStrategyInterface
     * @throws \InvalidArgumentException Si el tipo no es válido
     */
    public function create(string $shippingType): ShippingStrategyInterface
    {
        return match ($shippingType) {
            'standard' => new StandardShippingStrategy($this->config),
            'express' => new ExpressShippingStrategy($this->config),
            default => throw new \RuntimeException(
                "Invalid shipping_type. Use: standard or express"
            ),
        };
    }

    /**
     * Obtiene todas las estrategias disponibles
     *
     * @return array<ShippingStrategyInterface>
     */
    public function getAllStrategies(): array
    {
        return [
            new StandardShippingStrategy($this->config),
            new ExpressShippingStrategy($this->config),
        ];
    }

    /**
     * Verifica si un tipo de envío es válido
     *
     * @param string $shippingType Tipo a verificar
     * @return bool
     */
    public function isValidType(string $shippingType): bool
    {
        return in_array($shippingType, ['standard', 'express']);
    }
}
