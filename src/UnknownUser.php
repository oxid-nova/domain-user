<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

use DomainException;

/**
 * The platform does not have the user.
 *
 * @api The callers are in other packages.
 */
final class UnknownUser extends DomainException
{
    public function __construct()
    {
        parent::__construct('The user does not exist.');
    }
}
