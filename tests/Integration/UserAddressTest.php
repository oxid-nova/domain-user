<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Tests\Integration;

use OxidNova\Domain\User\Address;
use OxidNova\Domain\User\AddressUse;
use OxidNova\Domain\User\InvalidValue;
use OxidNova\Domain\User\Recipient;
use OxidNova\Domain\User\Tests\Support\UserApi;
use OxidNova\Domain\User\UnknownAddress;
use OxidNova\Domain\User\UnknownUser;
use OxidNova\Domain\User\UserAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The addresses of a user (sprint 11, story U-3). An address has a key that is unique for its user.
 */
final class UserAddressTest extends TestCase
{
    public function testUserGetsAddressesInTheOrderOfTheirKeys(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');

        $api->users()->saveAddress($user->id, 'work', UserApi::address('Factory Road 5'));
        $api->users()->saveAddress($user->id, 'home', UserApi::address());

        $addresses = $api->users()->find($user->id)->addresses ?? [];
        self::assertSame(['home', 'work'], array_map(static fn (UserAddress $one): string => $one->key, $addresses));
        self::assertEquals(new UserAddress('home', UserApi::address(), false, false), $addresses[0]);
    }

    public function testAddressWithOnlyTheRequiredFieldsKeepsTheOthersEmpty(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $recipient = new Recipient(null, 'Miller', null, null, null);
        $address = new Address($recipient, 'Main Street 1', null, '79098', 'Freiburg', null, 'DE');

        $api->users()->saveAddress($user->id, 'home', $address);

        self::assertEquals($address, $api->users()->find($user->id)?->addresses[0]->address);
    }

    public function testSecondSaveWithTheKeyChangesTheAddress(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->users()->saveAddress($user->id, 'home', UserApi::address());

        $api->users()->saveAddress($user->id, 'home', UserApi::address('New Street 9', 'AT'));

        $addresses = $api->users()->find($user->id)->addresses ?? [];
        self::assertCount(1, $addresses);
        self::assertSame(['New Street 9', 'AT'], [$addresses[0]->address->street, $addresses[0]->address->country]);
    }

    public function testTwoUsersCanUseTheSameKey(): void
    {
        $api = UserApi::migrated();
        $ada = $api->register('ada@example.com');
        $grace = $api->register('grace@example.com');

        $api->users()->saveAddress($ada->id, 'home', UserApi::address('Main Street 1'));
        $api->users()->saveAddress($grace->id, 'home', UserApi::address('Other Street 2'));

        self::assertSame('Main Street 1', $api->users()->find($ada->id)?->addresses[0]->address->street);
        self::assertSame('Other Street 2', $api->users()->find($grace->id)?->addresses[0]->address->street);
    }

    public function testRemovedAddressIsGone(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->users()->saveAddress($user->id, 'home', UserApi::address());

        $api->users()->removeAddress($user->id, 'home');

        self::assertSame([], $api->users()->find($user->id)?->addresses);
    }

    public function testOneAddressIsTheDefaultForAUse(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->users()->saveAddress($user->id, 'home', UserApi::address());
        $api->users()->saveAddress($user->id, 'work', UserApi::address('Factory Road 5'));

        $api->users()->setDefaultAddress($user->id, AddressUse::Billing, 'home');
        $api->users()->setDefaultAddress($user->id, AddressUse::Shipping, 'home');
        $api->users()->setDefaultAddress($user->id, AddressUse::Shipping, 'work');

        [$home, $work] = $api->users()->find($user->id)->addresses ?? [];
        self::assertSame([true, false], [$home->defaultBilling, $home->defaultShipping]);
        self::assertSame([false, true], [$work->defaultBilling, $work->defaultShipping]);
    }

    public function testChangeOfAnAddressKeepsItsDefaults(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->users()->saveAddress($user->id, 'home', UserApi::address());
        $api->users()->setDefaultAddress($user->id, AddressUse::Billing, 'home');

        $api->users()->saveAddress($user->id, 'home', UserApi::address('New Street 9'));

        self::assertTrue($api->users()->find($user->id)?->addresses[0]->defaultBilling);
    }

    public function testAddressOfAUserThatDoesNotExistIsRefused(): void
    {
        $this->expectException(UnknownUser::class);

        UserApi::migrated()->users()->saveAddress(str_repeat('0', 32), 'home', UserApi::address());
    }

    public function testDefaultWithAKeyThatTheUserDoesNotHaveIsRefused(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');

        $this->expectException(UnknownAddress::class);

        $api->users()->setDefaultAddress($user->id, AddressUse::Billing, 'home');
    }

    #[DataProvider('addressesThatAreNotValid')]
    public function testAddressThatIsNotValidIsRefusedWithItsField(string $key, Address $address, string $field): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');

        try {
            $api->users()->saveAddress($user->id, $key, $address);
            self::fail('The address was accepted.');
        } catch (InvalidValue $invalid) {
            self::assertSame($field, $invalid->field);
        }
    }

    /**
     * @return iterable<string, array{string, Address, string}>
     */
    public static function addressesThatAreNotValid(): iterable
    {
        $recipient = new Recipient('Ada', 'Miller', null, null, null);
        $unnamed = new Recipient('Ada', '', null, null, null);
        yield 'country that is no ISO code' => ['home', UserApi::address('Main Street 1', 'Germany'), 'country'];
        yield 'country in small letters' => ['home', UserApi::address('Main Street 1', 'de'), 'country'];
        yield 'no street' => ['home', UserApi::address(''), 'street'];
        yield 'street that is too long' => ['home', UserApi::address(str_repeat('s', 201)), 'street'];
        yield 'no key' => ['', UserApi::address(), 'address_key'];
        yield 'key that is too long' => [str_repeat('k', 65), UserApi::address(), 'address_key'];
        yield 'no last name' => [
            'home',
            new Address($unnamed, 'Main Street 1', null, '79098', 'Freiburg', null, 'DE'),
            'last_name',
        ];
        yield 'postal code that is too long' => [
            'home',
            new Address($recipient, 'Main Street 1', null, str_repeat('1', 21), 'Freiburg', null, 'DE'),
            'postal_code',
        ];
        yield 'no city' => ['home', new Address($recipient, 'Main Street 1', null, '79098', '', null, 'DE'), 'city'];
    }
}
