<?php

namespace App\Exception;

/**
 * FASE 05: DomainException - Excepción base del dominio
 *
 * ✅ VENTAJAS:
 * - Jerarquía clara de excepciones
 * - Diferencia errores de dominio de errores técnicos
 * - Facilita el manejo específico de errores
 * - Mejora la semántica del código
 */
abstract class DomainException extends \RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
