<?php

namespace App\Exception;

/**
 * FASE 05: ValidationException
 *
 * Se lanza cuando hay errores de validación en la entrada
 */
class ValidationException extends DomainException
{
    private array $errors = [];

    public static function withErrors(array $errors): self
    {
        $exception = new self('Validation failed');
        $exception->errors = $errors;
        return $exception;
    }

    public static function withMessage(string $message): self
    {
        return new self($message);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
