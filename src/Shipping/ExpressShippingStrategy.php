<?php

namespace App\Shipping;

use App\Config\ShippingConfig;

/**
 * FASE 05: ExpressShippingStrategy - Configuración Externa
 *
 * ✅ MEJORAS FASE 05:
 * - Costos configurables desde YAML
 * - Sin constantes hardcoded
 * - Usa ShippingConfig para encapsular configuración
 *
 * ANTES (Fase 03): Constantes COST_SPAIN, COST_EUROPE, etc.
 * DESPUÉS (Fase 05): ShippingConfig inyectado
 */
class ExpressShippingStrategy implements ShippingStrategyInterface
{
    public function __construct(
        private readonly ShippingConfig $config
    ) {
    }

    public function calculate(string $country): float
    {
        if ($country === 'ES') {
            return $this->config->spainExpress;
        }

        if (in_array($country, $this->config->europeCountries)) {
            return $this->config->europeExpress;
        }

        return $this->config->internationalExpress;
    }

    public function getName(): string
    {
        return 'express';
    }

    public function supports(string $country): bool
    {
        // Esta estrategia soporta todos los países
        return true;
    }
}
