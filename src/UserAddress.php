<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

/**
 * An address of a user. The key is unique for the user.
 *
 * @api The callers are in other packages.
 */
final readonly class UserAddress
{
    public function __construct(
        public string $key,
        public Address $address,
        public bool $defaultBilling,
        public bool $defaultShipping,
    ) {
    }
}
