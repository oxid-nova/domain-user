<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Storage;

use Doctrine\DBAL\Connection;
use OxidNova\Domain\User\UnknownUser;

/**
 * The public ID of a user (32 hexadecimal characters) and the number that the tables of the module use.
 */
final readonly class UserIds
{
    private const string FORM = '/^[0-9a-f]{32}$/';

    public function __construct(private Connection $connection)
    {
    }

    public static function create(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function isId(string $text): bool
    {
        return preg_match(self::FORM, $text) === 1;
    }

    /**
     * @throws UnknownUser
     */
    public function number(string $publicId): int
    {
        $number = self::isId($publicId)
            ? $this->connection->fetchOne('SELECT id FROM user_users WHERE public_id = ?', [$publicId])
            : false;

        return is_numeric($number) ? (int) $number : throw new UnknownUser();
    }
}
