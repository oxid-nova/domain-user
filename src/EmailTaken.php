<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

use DomainException;

/**
 * A user has the e-mail address already.
 *
 * @api The callers are in other packages.
 */
final class EmailTaken extends DomainException
{
    public function __construct()
    {
        parent::__construct('A user has this e-mail address.');
    }
}
