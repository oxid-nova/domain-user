<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

/**
 * A user of the platform: a person with an account. The public contract says "customer".
 *
 * @api The callers are in other packages.
 */
final readonly class User
{
    /**
     * @param string $id the ID of the public contract, 32 hexadecimal characters
     * @param string|null $externalId the ID of the user in a system of the merchant
     * @param string $email in small letters; unique
     * @param list<UserAddress> $addresses in the order of their keys
     * @param list<string> $groups the keys of the groups, in their order
     * @param string|null $mainGroup the key of the main group
     */
    public function __construct(
        public string $id,
        public ?string $externalId,
        public string $email,
        public bool $active,
        public UserProfile $profile,
        public array $addresses,
        public array $groups,
        public ?string $mainGroup,
    ) {
    }
}
