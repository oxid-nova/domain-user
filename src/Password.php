<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

use SensitiveParameter;

/**
 * The platform keeps no password, only a hash that takes time to compute (Argon2id, the defaults of PHP).
 */
final readonly class Password
{
    public static function hash(#[SensitiveParameter] string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID);
    }
}
