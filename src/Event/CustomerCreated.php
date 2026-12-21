<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Event;

use OxidNova\Domain\User\User;

/**
 * The event "customer.created@1" of the public contract (schema "events/customer.created.v1.json").
 */
final readonly class CustomerCreated
{
    public const string TYPE = 'customer.created';
    public const int VERSION = 1;

    /**
     * @return array<string, mixed> the payload: the reference of the customer (schema "common/customer-ref.json")
     */
    public static function payload(User $user): array
    {
        $reference = [
            'id' => $user->id,
            'external_id' => $user->externalId,
            'email' => $user->email,
            'group' => $user->mainGroup,
        ];

        return ['customer' => array_filter($reference, static fn (?string $value): bool => $value !== null)];
    }
}
