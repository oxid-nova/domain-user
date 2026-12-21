<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Api\V1;

use OxidNova\Domain\User\Address;
use OxidNova\Domain\User\User;
use OxidNova\Domain\User\UserAddress;

/**
 * A user as the public contract shows it (schema "Customer" of "merchant-api.v1.yaml"). The contract gives
 * a type to each optional field and does not permit null for it: a value that the user does not have is
 * left out. Only "external_id" can be null.
 */
final readonly class CustomerView
{
    /**
     * @return array<string, mixed>
     */
    public static function from(User $user): array
    {
        $optional = [
            'first_name' => $user->profile->firstName,
            'last_name' => $user->profile->lastName,
            'company' => $user->profile->company,
            'vat_id' => $user->profile->vatId,
            'customer_group' => $user->mainGroup,
            'price_list' => $user->profile->priceList,
        ];

        return [
            'id' => $user->id,
            'external_id' => $user->externalId,
            'email' => $user->email,
            ...self::present($optional),
            'active' => $user->active,
            'addresses' => array_map(
                static fn (UserAddress $one): array => self::address($one->address),
                $user->addresses,
            ),
        ];
    }

    /**
     * @return array<string, string> the fields of the schema "common/address.json"
     */
    private static function address(Address $address): array
    {
        return self::present([
            'first_name' => $address->recipient->firstName,
            'last_name' => $address->recipient->lastName,
            'company' => $address->recipient->company,
            'street' => $address->street,
            'street_2' => $address->street2,
            'postal_code' => $address->postalCode,
            'city' => $address->city,
            'region' => $address->region,
            'country' => $address->country,
            'phone' => $address->recipient->phone,
            'vat_id' => $address->recipient->vatId,
        ]);
    }

    /**
     * @param array<string, string|null> $fields
     *
     * @return array<string, string>
     */
    private static function present(array $fields): array
    {
        return array_filter($fields, static fn (?string $value): bool => $value !== null);
    }
}
