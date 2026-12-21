<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

/**
 * The person or company of an address.
 *
 * @api The callers are in other packages.
 */
final readonly class Recipient
{
    private const int NAME_LENGTH = 100;

    public function __construct(
        public ?string $firstName,
        public string $lastName,
        public ?string $company,
        public ?string $phone,
        public ?string $vatId,
    ) {
    }

    /**
     * @throws InvalidValue
     */
    public function check(): void
    {
        self::checkName($this->firstName, $this->lastName);
        InvalidValue::unlessText('company', $this->company, 200);
        InvalidValue::unlessText('phone', $this->phone, 50);
        InvalidValue::unlessText('vat_id', $this->vatId, 50);
    }

    /**
     * The rule of a name is the same for a user and for an address.
     *
     * @throws InvalidValue
     */
    public static function checkName(?string $firstName, string $lastName): void
    {
        InvalidValue::unlessText('first_name', $firstName, self::NAME_LENGTH);
        InvalidValue::unlessFilled('last_name', $lastName, self::NAME_LENGTH);
    }
}
