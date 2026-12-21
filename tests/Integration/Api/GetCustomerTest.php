<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Tests\Integration\Api;

use OxidNova\Domain\User\AddressUse;
use OxidNova\Domain\User\Tests\Support\UserApi;
use OxidNova\Domain\User\Tests\Support\UserDatabase;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * GET /v1/customers/{customerId} of the public contract (sprint 11, story U-6). The container tests of the
 * runtime image check the response against the contract file; this test fixes each field.
 */
final class GetCustomerTest extends TestCase
{
    public function testCustomerHasEachFieldOfTheContract(): void
    {
        $connection = UserDatabase::migrated();
        $api = UserApi::on($connection);
        $user = $api->register('ada@example.com');
        $api->users()->saveAddress($user->id, 'home', UserApi::address());
        $api->users()->saveAddress($user->id, 'work', UserApi::address('Factory Road 5'));
        $api->users()->setDefaultAddress($user->id, AddressUse::Billing, 'home');
        $api->groups()->create('retail', 'Retail');
        $api->groups()->create('b2b', 'Business');
        $api->groups()->assign($user->id, 'retail');
        $api->groups()->assignMain($user->id, 'b2b');
        $connection->update(
            'user_users',
            ['external_id' => 'ERP-7', 'company' => 'Acme GmbH', 'vat_id' => 'DE123456789', 'price_list' => 'wholesale'],
            ['public_id' => $user->id],
        );

        $result = $api->call('getCustomer', ['customerId' => $user->id]);

        self::assertSame(200, $result->status);
        $home = [
            'first_name' => 'Ada',
            'last_name' => 'Miller',
            'company' => 'Acme GmbH',
            'street' => 'Main Street 1',
            'street_2' => 'Floor 2',
            'postal_code' => '79098',
            'city' => 'Freiburg',
            'region' => 'BW',
            'country' => 'DE',
            'phone' => '+49 761 1234',
            'vat_id' => 'DE123456789',
        ];
        self::assertSame([
            'id' => $user->id,
            'external_id' => 'ERP-7',
            'email' => 'ada@example.com',
            'first_name' => 'Ada',
            'last_name' => 'Miller',
            'company' => 'Acme GmbH',
            'vat_id' => 'DE123456789',
            'customer_group' => 'b2b',
            'price_list' => 'wholesale',
            'active' => true,
            'addresses' => [$home, ['street' => 'Factory Road 5'] + $home],
        ], $result->body);
    }

    /**
     * The contract gives a type to each optional field and does not permit null for it, with the exception
     * of "external_id": a value that the customer does not have is left out.
     */
    public function testCustomerWithoutOptionalValuesLeavesThemOut(): void
    {
        $connection = UserDatabase::migrated();
        $api = UserApi::on($connection);
        $user = $api->register('ada@example.com');
        $connection->update('user_users', ['first_name' => null, 'active' => 0], ['public_id' => $user->id]);

        $result = $api->call('getCustomer', ['customerId' => $user->id]);

        self::assertSame([
            'id' => $user->id,
            'external_id' => null,
            'email' => 'ada@example.com',
            'last_name' => 'Miller',
            'active' => false,
            'addresses' => [],
        ], $result->body);
        self::assertNotInstanceOf(stdClass::class, $result->body['addresses']);
    }

    public function testCustomerThatThePlatformDoesNotHaveIsNotFound(): void
    {
        $api = UserApi::migrated();
        $api->register('ada@example.com');

        self::assertSame(404, $api->call('getCustomer', ['customerId' => str_repeat('0', 32)])->status);
        self::assertSame(404, $api->call('getCustomer', ['customerId' => 'ada@example.com'])->status);
    }

    /**
     * No answer of the API shows the hash of a password.
     */
    public function testAnswerHasNoPasswordHash(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');

        $body = (string) json_encode($api->call('getCustomer', ['customerId' => $user->id])->body);

        self::assertStringNotContainsString('argon2', $body);
        self::assertStringNotContainsString('password', $body);
    }

    /**
     * Performance budget: 3 statements for a customer (user, addresses, groups).
     */
    public function testCustomerNeedsThreeStatements(): void
    {
        $api = UserApi::migrated();
        $user = $api->register('ada@example.com');
        $api->users()->saveAddress($user->id, 'home', UserApi::address());
        UserDatabase::takeStatements();

        $api->call('getCustomer', ['customerId' => $user->id]);

        self::assertCount(3, UserDatabase::takeStatements());
    }
}
