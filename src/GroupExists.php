<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

use DomainException;

/**
 * A group has the key already.
 *
 * @api The callers are in other packages.
 */
final class GroupExists extends DomainException
{
    public function __construct()
    {
        parent::__construct('A group has this key.');
    }
}
