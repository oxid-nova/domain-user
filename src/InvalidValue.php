<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

use DomainException;

/**
 * A value that breaks a rule of the module. The field has the name of the public contract.
 *
 * @api The callers are in other packages.
 */
final class InvalidValue extends DomainException
{
    public function __construct(public readonly string $field, string $rule)
    {
        parent::__construct($field . ': ' . $rule);
    }

    /**
     * @throws self when the text is longer than the field permits
     */
    public static function unlessText(string $field, ?string $text, int $length): void
    {
        if ($text !== null && mb_strlen($text) > $length) {
            throw new self($field, sprintf('Not more than %d characters.', $length));
        }
    }

    /**
     * @throws self when the text is empty or longer than the field permits
     */
    public static function unlessFilled(string $field, string $text, int $length): void
    {
        if (trim($text) === '') {
            throw new self($field, 'A value is necessary.');
        }
        self::unlessText($field, $text, $length);
    }

    /**
     * @throws self when the text does not have the form
     */
    public static function unlessForm(string $field, string $text, string $pattern, string $rule): void
    {
        if (preg_match($pattern, $text) !== 1) {
            throw new self($field, $rule);
        }
    }
}
