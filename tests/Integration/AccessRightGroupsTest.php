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
 * The access right groups of a user (sprint 11, story U-5). A group holds names of access rights; a user
 * has the rights of each of its groups. No operation checks a right in this sprint.
 */
final class AccessRightGroupsTest extends TestCase
{
    public function testUserHasTheRightsOfEachOfItsGroupsOneTime(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->accessRightGroups()->create('buyers', 'Buyers', ['order.place', 'order.read_own']);
        $api->accessRightGroups()->create('managers', 'Managers', ['order.read_all_of_company', 'order.place']);
        $api->accessRightGroups()->create('auditors', 'Auditors', ['invoice.read']);

        $api->accessRightGroups()->assign($user->id, 'managers');
        $api->accessRightGroups()->assign($user->id, 'buyers');
        $api->accessRightGroups()->assign($user->id, 'buyers');

        self::assertSame(
            ['order.place', 'order.read_all_of_company', 'order.read_own'],
            $api->accessRightGroups()->rightsOf($user->id),
        );
    }

    public function testUserWithoutAGroupHasNoRight(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->accessRightGroups()->create('buyers', 'Buyers', ['order.place']);

        self::assertSame([], $api->accessRightGroups()->rightsOf($user->id));
        self::assertSame([], $api->accessRightGroups()->rightsOf(str_repeat('0', 32)));
    }

    public function testGroupWithoutARightIsPermitted(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->accessRightGroups()->create('guests', 'Guests', []);

        $api->accessRightGroups()->assign($user->id, 'guests');

        self::assertSame([], $api->accessRightGroups()->rightsOf($user->id));
    }

    /**
     * Performance budget: the rights of a user are read with one statement.
     */
    public function testRightsAreReadWithOneStatement(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        for ($number = 1; $number <= 10; $number++) {
            $api->accessRightGroups()->create('group-' . $number, 'Group', ['area.right_' . $number, 'area.shared']);
            $api->accessRightGroups()->assign($user->id, 'group-' . $number);
        }
        UserDatabase::takeStatements();

        $rights = $api->accessRightGroups()->rightsOf($user->id);

        self::assertCount(1, UserDatabase::takeStatements());
        self::assertCount(11, $rights);
    }

    public function testSecondGroupWithTheKeyIsRefusedAndKeepsTheFirst(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->accessRightGroups()->create('buyers', 'Buyers', ['order.place']);
        $api->accessRightGroups()->assign($user->id, 'buyers');

        try {
            $api->accessRightGroups()->create('buyers', 'Other', ['order.cancel']);
            self::fail('The second group was accepted.');
        } catch (GroupExists) {
            self::assertSame(['order.place'], $api->accessRightGroups()->rightsOf($user->id));
        }
    }

    /**
     * A right is a name of the form "<area>.<action>". The list of the rights comes with the first
     * operation that checks one.
     */
    public function testNameThatIsNoRightIsRefused(): void
    {
        $groups = UserApi::migrated()->accessRightGroups();

        $long = str_repeat('a', 64) . '.' . str_repeat('b', 64);

        foreach (['', 'order', 'Order.place', 'order.place now', 'order.', '.place', $long] as $right) {
            try {
                $groups->create('group', 'Group', ['order.place', $right]);
                self::fail('The right "' . $right . '" was accepted.');
            } catch (InvalidValue $invalid) {
                self::assertSame('access_right', $invalid->field);
            }
        }
        $groups->create('group', 'Group', ['order.place']);
    }

    public function testGroupThatDoesNotExistIsRefused(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');

        $this->expectException(UnknownGroup::class);

        $api->accessRightGroups()->assign($user->id, 'buyers');
    }

    public function testGroupForAUserThatDoesNotExistIsRefused(): void
    {
        $api = UserApi::migrated();
        $api->accessRightGroups()->create('buyers', 'Buyers', ['order.place']);

        $this->expectException(UnknownUser::class);

        $api->accessRightGroups()->assign(str_repeat('0', 32), 'buyers');
    }
}
