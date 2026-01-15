<?php

namespace App\Shipping;

use App\Config\ShippingConfig;

/**
 * FASE 05: StandardShippingStrategy - Configuración Externa
 *
 * ✅ MEJORAS FASE 05:
 * - Costos configurables desde YAML
 * - Sin constantes hardcoded
 * - Usa ShippingConfig para encapsular configuración
 *
 * ANTES (Fase 03): Constantes COST_SPAIN, COST_EUROPE, etc.
 * DESPUÉS (Fase 05): ShippingConfig inyectado
 */
class StandardShippingStrategy implements ShippingStrategyInterface
{
    public function __construct(
        private readonly ShippingConfig $config
    ) {
    }

    public function calculate(string $country): float
    {
        if ($country === 'ES') {
            return $this->config->spainStandard;
        }

        if (in_array($country, $this->config->europeCountries)) {
            return $this->config->europeStandard;
        }

        return $this->config->internationalStandard;
    }

    public function getName(): string
    {
        return 'standard';
    }

    public function supports(string $country): bool
    {
        // Esta estrategia soporta todos los países
        return true;
    }
}
