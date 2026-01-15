<?php

namespace App\Service;

/**
 * FASE 05: TaxCalculatorService - Configuración Externa
 *
 * ✅ MEJORAS FASE 05:
 * - Tasa de impuesto configurable desde YAML
 * - Sin constantes hardcoded
 * - Fácil ajustar tasas sin cambiar código
 * - Diferentes tasas por entorno (dev/prod/test)
 *
 * ANTES (Fase 02): const DEFAULT_TAX_RATE = 0.21
 * DESPUÉS (Fase 05): Inyectado desde configuración
 */
class TaxCalculatorService
{
    public function __construct(
        private readonly float $taxRate
    ) {
    }

    /**
     * Calcula el impuesto (IVA) sobre un subtotal
     *
     * @param float $subtotal Subtotal sobre el que calcular el impuesto
     * @return float Monto del impuesto calculado
     */
    public function calculate(float $subtotal): float
    {
        return $subtotal * $this->taxRate;
    }

    /**
     * Obtiene la tasa de impuesto actual
     *
     * @return float Tasa de impuesto (0.21 = 21%)
     */
    public function getTaxRate(): float
    {
        return $this->taxRate;
    }
}
