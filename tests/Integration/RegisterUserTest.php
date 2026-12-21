<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Tests\Integration;

use OxidNova\Domain\User\EmailTaken;
use OxidNova\Domain\User\InvalidValue;
use OxidNova\Domain\User\Registration;
use OxidNova\Domain\User\Tests\Support\UserApi;
use OxidNova\Domain\User\Tests\Support\UserDatabase;
use OxidNova\Domain\User\UnknownUser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The module interface "Users" (sprint 11, story U-3): a user comes into the platform by a registration.
 */
final class RegisterUserTest extends TestCase
{
    public function testRegisteredUserIsFoundByItsIdAndByItsEmail(): void
    {
        $users = UserApi::migrated()->users();

        $user = $users->register(new Registration(' Ada.Miller@Example.COM ', UserApi::PASSWORD, 'Ada', 'Miller'));

        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $user->id);
        self::assertSame('ada.miller@example.com', $user->email);
        self::assertSame(['Ada', 'Miller'], [$user->profile->firstName, $user->profile->lastName]);
        self::assertTrue($user->active);
        self::assertSame([[], [], null, null], [$user->addresses, $user->groups, $user->mainGroup, $user->externalId]);
        self::assertEquals($user, $users->find($user->id));
        self::assertEquals($user, $users->findByEmail('ADA.MILLER@example.com'));
    }

    public function testUserThatDoesNotExistIsNotFound(): void
    {
        $users = UserApi::migrated()->users();

        self::assertNull($users->find(str_repeat('0', 32)));
        self::assertNull($users->find('no id of the platform'));
        self::assertNull($users->findByEmail('nobody@example.com'));
    }

    public function testEachUserGetsItsOwnId(): void
    {
        $api = UserApi::migrated();

        self::assertNotSame($api->register('a@example.com')->id, $api->register('b@example.com')->id);
    }

    public function testSecondRegistrationWithTheEmailIsRefusedWithoutRegardToCase(): void
    {
        $api = UserApi::migrated();
        $first = $api->register('ada@example.com');

        try {
            $api->register('ADA@Example.com', 'Other');
            self::fail('The second registration was accepted.');
        } catch (EmailTaken) {
            self::assertEquals($first, $api->users()->findByEmail('ada@example.com'));
        }
    }

    /**
     * A request of the platform runs in one database transaction. PostgreSQL refuses each statement after a
     * failed one: the registration must leave the transaction of its caller in order.
     */
    public function testRefusedRegistrationLeavesTheTransactionOfTheCallerInOrder(): void
    {
        $connection = UserDatabase::migrated();
        $api = UserApi::on($connection);
        $api->register('ada@example.com');

        $connection->beginTransaction();
        try {
            $api->register('ada@example.com');
            self::fail('The second registration was accepted.');
        } catch (EmailTaken) {
            $other = $api->register('grace@example.com');
        }
        $connection->commit();

        self::assertEquals($other, $api->users()->find($other->id));
    }

    /**
     * The platform keeps no password: only a hash that takes time to compute (Argon2id).
     */
    public function testPasswordIsStoredAsAnArgon2idHashOnly(): void
    {
        $connection = UserDatabase::migrated();
        UserApi::on($connection)->register('ada@example.com');

        $hash = $connection->fetchOne('SELECT password_hash FROM user_users');

        self::assertIsString($hash);
        self::assertStringStartsWith('$argon2id$', $hash);
        self::assertTrue(password_verify(UserApi::PASSWORD, $hash));
        $row = json_encode($connection->fetchAssociative('SELECT * FROM user_users'));
        self::assertStringNotContainsString(UserApi::PASSWORD, (string) $row);
    }

    #[DataProvider('registrationsThatAreNotValid')]
    public function testRegistrationThatIsNotValidIsRefusedWithItsField(Registration $registration, string $field): void
    {
        $api = UserApi::migrated();

        try {
            $api->users()->register($registration);
            self::fail('The registration was accepted.');
        } catch (InvalidValue $invalid) {
            self::assertSame($field, $invalid->field);
            self::assertSame([], $api->events->events);
        }
    }

    /**
     * @return iterable<string, array{Registration, string}>
     */
    public static function registrationsThatAreNotValid(): iterable
    {
        $password = UserApi::PASSWORD;
        yield 'no e-mail address' => [new Registration('ada', $password, 'Ada', 'Miller'), 'email'];
        yield 'e-mail that is too long' => [
            new Registration(str_repeat('a', 250) . '@example.com', $password, 'Ada', 'Miller'),
            'email',
        ];
        yield 'password of 9 characters' => [
            new Registration('a@example.com', '123456789', 'Ada', 'Miller'),
            'password',
        ];
        yield 'no last name' => [new Registration('a@example.com', $password, 'Ada', ' '), 'last_name'];
        yield 'last name that is too long' => [
            new Registration('a@example.com', $password, 'Ada', str_repeat('m', 101)),
            'last_name',
        ];
        yield 'first name that is too long' => [
            new Registration('a@example.com', $password, str_repeat('a', 101), 'Miller'),
            'first_name',
        ];
    }

    public function testPasswordOf10CharactersIsAccepted(): void
    {
        $users = UserApi::migrated()->users();

        $user = $users->register(new Registration('a@example.com', 'äöü4567890', null, 'Miller'));

        self::assertNull($user->profile->firstName);
    }

    public function testNameOfAUserChanges(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');

        $api->users()->changeName($user->id, null, 'Lovelace');

        $changed = $api->users()->find($user->id);
        self::assertSame([null, 'Lovelace'], [$changed?->profile->firstName, $changed?->profile->lastName]);
    }

    public function testChangeOfAUserThatDoesNotExistIsRefused(): void
    {
        $this->expectException(UnknownUser::class);

        UserApi::migrated()->users()->changeName(str_repeat('0', 32), 'Ada', 'Lovelace');
    }
}
