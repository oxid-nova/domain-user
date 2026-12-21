<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

use DomainException;

/**
 * The user does not have an address with the key.
 *
 * @api The callers are in other packages.
 */
final class UnknownAddress extends DomainException
{
    public function __construct()
    {
        parent::__construct('The user has no address with this key.');
    }
}
