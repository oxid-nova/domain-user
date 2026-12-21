<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

use SensitiveParameter;

/**
 * What a person gives to get an account.
 *
 * @api The callers are in other packages.
 */
final readonly class Registration
{
    private const int EMAIL_LENGTH = 254;
    private const int PASSWORD_LENGTH = 10;

    public string $email;

    public string $lastName;

    public function __construct(
        string $email,
        #[SensitiveParameter] public string $password,
        public ?string $firstName,
        string $lastName,
    ) {
        $this->email = mb_strtolower(trim($email));
        $this->lastName = trim($lastName);
    }

    /**
     * @throws InvalidValue
     */
    public function check(): void
    {
        $isEmail = filter_var($this->email, FILTER_VALIDATE_EMAIL) !== false;
        if (!$isEmail || strlen($this->email) > self::EMAIL_LENGTH) {
            throw new InvalidValue('email', 'An e-mail address is necessary.');
        }
        if (mb_strlen($this->password) < self::PASSWORD_LENGTH) {
            throw new InvalidValue('password', sprintf('A password has %d characters or more.', self::PASSWORD_LENGTH));
        }
        Recipient::checkName($this->firstName, $this->lastName);
    }
}
