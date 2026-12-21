<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

use DomainException;

/**
 * The platform does not have the group.
 *
 * @api The callers are in other packages.
 */
final class UnknownGroup extends DomainException
{
    public function __construct()
    {
        parent::__construct('The group does not exist.');
    }
}
