<?php

namespace App\Discount;

/**
 * FASE 05: VolumeDiscountStrategy - Configuración Externa
 *
 * ✅ MEJORAS FASE 05:
 * - Umbral y tasa configurables desde YAML
 * - Sin constantes hardcoded
 * - Fácil ajustar reglas sin cambiar código
 *
 * ANTES (Fase 03): const THRESHOLD = 10, const DISCOUNT_RATE = 0.10
 * DESPUÉS (Fase 05): Inyectado desde configuración
 */
class VolumeDiscountStrategy implements DiscountStrategyInterface
{
    public function __construct(
        private readonly int $threshold,
        private readonly float $discountRate
    ) {
    }

    public function calculate(float $subtotal, int $totalItems): float
    {
        if (!$this->applies($subtotal, $totalItems)) {
            return 0;
        }

        return $subtotal * $this->discountRate;
    }

    public function applies(float $subtotal, int $totalItems): bool
    {
        return $totalItems > $this->threshold;
    }

    public function getName(): string
    {
        return 'volume_discount';
    }

    /**
     * Obtiene el umbral de items para el descuento
     *
     * @return int
     */
    public function getThreshold(): int
    {
        return $this->threshold;
    }

    /**
     * Obtiene la tasa de descuento
     *
     * @return float
     */
    public function getDiscountRate(): float
    {
        return $this->discountRate;
    }
}
