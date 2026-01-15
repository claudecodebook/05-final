<?php

namespace App\Exception;

/**
 * FASE 05: UserNotFoundException
 *
 * Se lanza cuando se intenta acceder a un usuario que no existe
 */
class UserNotFoundException extends DomainException
{
    public static function withId(int $userId): self
    {
        return new self("User with ID {$userId} not found");
    }
}
