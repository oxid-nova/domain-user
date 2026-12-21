<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Tests\Integration;

use OxidNova\Domain\User\GroupExists;
use OxidNova\Domain\User\InvalidValue;
use OxidNova\Domain\User\Tests\Support\UserApi;
use OxidNova\Domain\User\Tests\Support\UserDatabase;
use OxidNova\Domain\User\UnknownGroup;
use OxidNova\Domain\User\UnknownUser;
use PHPUnit\Framework\TestCase;

/**
 * The groups of a user (sprint 11, story U-5). A user has several groups; one of them is the main group,
 * which the public contract shows as "customer_group".
 */
final class UserGroupsTest extends TestCase
{
    public function testUserHasItsGroupsInTheOrderOfTheirKeysAndOneMainGroup(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        foreach (['retail', 'b2b', 'newsletter'] as $key) {
            $api->groups()->create($key, 'Group ' . $key);
        }

        $api->groups()->assign($user->id, 'retail');
        $api->groups()->assign($user->id, 'newsletter');
        $api->groups()->assignMain($user->id, 'b2b');

        $found = $api->users()->find($user->id);
        self::assertSame(['b2b', 'newsletter', 'retail'], $found?->groups);
        self::assertSame('b2b', $found->mainGroup);
    }

    /**
     * PHP makes a number of an array key that is a text of digits. A key of a group stays a text.
     */
    public function testGroupKeyOfDigitsStaysAText(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->groups()->create('0', 'Zero');
        $api->groups()->create('10', 'Ten');
        $api->groups()->assign($user->id, '10');
        $api->groups()->assignMain($user->id, '0');

        $found = $api->users()->find($user->id);

        self::assertSame([['0', '10'], '0'], [$found?->groups, $found?->mainGroup]);
        self::assertSame('0', $api->call('getCustomer', ['customerId' => $user->id])->body['customer_group'] ?? null);
    }

    public function testNewMainGroupTakesThePlaceOfTheOldOne(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->groups()->create('retail', 'Retail');
        $api->groups()->create('b2b', 'Business');
        $api->groups()->assignMain($user->id, 'retail');

        $api->groups()->assignMain($user->id, 'b2b');

        $found = $api->users()->find($user->id);
        self::assertSame(['b2b', 'retail'], $found?->groups);
        self::assertSame('b2b', $found->mainGroup);
    }

    public function testSecondAssignmentOfAGroupChangesNothing(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->groups()->create('retail', 'Retail');
        $api->groups()->assignMain($user->id, 'retail');

        $api->groups()->assign($user->id, 'retail');

        $found = $api->users()->find($user->id);
        self::assertSame([['retail'], 'retail'], [$found?->groups, $found?->mainGroup]);
    }

    public function testGroupsOfAUserAreNotTheGroupsOfAnotherUser(): void
    {
        $api = UserApi::migrated();
        $ada = $api->register('ada@example.com');
        $grace = $api->register('grace@example.com');
        $api->groups()->create('b2b', 'Business');

        $api->groups()->assignMain($ada->id, 'b2b');

        $other = $api->users()->find($grace->id);
        self::assertSame([[], null], [$other?->groups, $other?->mainGroup]);
    }

    public function testSecondGroupWithTheKeyIsRefused(): void
    {
        $groups = UserApi::migrated()->groups();
        $groups->create('b2b', 'Business');

        $this->expectException(GroupExists::class);

        $groups->create('b2b', 'Other');
    }

    /**
     * The key of a group is a value of the public contract ("customer_group", pattern of "customer-ref").
     */
    public function testKeyThatTheContractDoesNotPermitIsRefused(): void
    {
        $groups = UserApi::migrated()->groups();

        foreach (['', 'B2B', 'b2b customers', '-b2b', str_repeat('g', 65)] as $key) {
            try {
                $groups->create($key, 'Group');
                self::fail('The key "' . $key . '" was accepted.');
            } catch (InvalidValue $invalid) {
                self::assertSame('group_key', $invalid->field);
            }
        }
    }

    public function testGroupThatDoesNotExistIsRefused(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');

        $this->expectException(UnknownGroup::class);

        $api->groups()->assign($user->id, 'b2b');
    }

    public function testGroupForAUserThatDoesNotExistIsRefused(): void
    {
        $api = UserApi::migrated();
        $api->groups()->create('b2b', 'Business');

        $this->expectException(UnknownUser::class);

        $api->groups()->assign(str_repeat('0', 32), 'b2b');
    }

    /**
     * Performance budget: a user is read with 3 statements (user, addresses, groups), for each number of
     * addresses and groups.
     */
    public function testUserIsReadWithAConstantNumberOfStatements(): void
    {
        $api = UserApi::migrated();
        $small = $api->register('small@example.com');
        $large = $api->register('large@example.com');
        for ($number = 1; $number <= 20; $number++) {
            $api->groups()->create('group-' . $number, 'Group ' . $number);
            $api->groups()->assign($large->id, 'group-' . $number);
            $api->users()->saveAddress($large->id, 'address-' . $number, UserApi::address());
        }
        UserDatabase::takeStatements();

        $api->users()->find($small->id);
        $forSmall = count(UserDatabase::takeStatements());
        $found = $api->users()->find($large->id);
        $forLarge = count(UserDatabase::takeStatements());

        self::assertSame([3, 3], [$forSmall, $forLarge]);
        self::assertCount(20, $found->groups ?? []);
        self::assertCount(20, $found->addresses ?? []);
    }
}
