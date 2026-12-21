<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

/**
 * The values of a user that describe the person and the terms of trade.
 *
 * @api The callers are in other packages.
 */
final readonly class UserProfile
{
    /**
     * @param string|null $priceList the key of the price list of the user
     */
    public function __construct(
        public ?string $firstName,
        public string $lastName,
        public ?string $company,
        public ?string $vatId,
        public ?string $priceList,
    ) {
    }
}
