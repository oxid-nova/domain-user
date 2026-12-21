<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

/**
 * A postal address with the fields of the public contract (schema "common/address.json").
 *
 * @api The callers are in other packages.
 */
final readonly class Address
{
    private const string COUNTRY = '/^[A-Z]{2}$/';

    /**
     * @param string $country ISO 3166-1 alpha-2
     */
    public function __construct(
        public Recipient $recipient,
        public string $street,
        public ?string $street2,
        public string $postalCode,
        public string $city,
        public ?string $region,
        public string $country,
    ) {
    }

    /**
     * @throws InvalidValue
     */
    public function check(): void
    {
        $this->recipient->check();
        InvalidValue::unlessFilled('street', $this->street, 200);
        InvalidValue::unlessText('street_2', $this->street2, 200);
        InvalidValue::unlessFilled('postal_code', $this->postalCode, 20);
        InvalidValue::unlessFilled('city', $this->city, 100);
        InvalidValue::unlessText('region', $this->region, 100);
        if (preg_match(self::COUNTRY, $this->country) !== 1) {
            throw new InvalidValue('country', 'Use the two capital letters of ISO 3166-1.');
        }
    }
}
