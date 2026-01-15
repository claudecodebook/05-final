<?php

namespace App\Config;

/**
 * FASE 05: ShippingConfig - Configuración de envío
 *
 * ✅ VENTAJAS:
 * - Encapsula toda la configuración de envío
 * - Tipo-seguro
 * - Fácil de testear
 * - Un solo objeto en lugar de muchos parámetros
 */
readonly class ShippingConfig
{
    public function __construct(
        public float $spainStandard,
        public float $spainExpress,
        public float $europeStandard,
        public float $europeExpress,
        public array $europeCountries,
        public float $internationalStandard,
        public float $internationalExpress
    ) {
    }
}
