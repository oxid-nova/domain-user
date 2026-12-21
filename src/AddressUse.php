<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

/**
 * What a default address is for. The value is the column of the address table.
 *
 * @api The callers are in other packages.
 */
enum AddressUse: string
{
    case Billing = 'default_billing';
    case Shipping = 'default_shipping';
}
