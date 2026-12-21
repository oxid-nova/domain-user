<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Tests\Integration;

use OxidNova\Domain\User\EmailTaken;
use OxidNova\Domain\User\Tests\Support\UserApi;
use PHPUnit\Framework\TestCase;

/**
 * The event "customer.created@1" (sprint 11, story U-4). The module records it through the event recorder
 * of the kernel, in the transaction that writes the user. The public contract says "customer".
 */
final class CustomerCreatedEventTest extends TestCase
{
    public function testRegistrationRecordsTheEventWithTheReferenceOfTheCustomer(): void
    {
        $api = UserApi::migrated();

        $user = $api->register('ada@example.com');

        self::assertSame(
            [['customer.created', 1, ['customer' => ['id' => $user->id, 'email' => 'ada@example.com']]]],
            $api->events->events,
        );
    }

    public function testRefusedRegistrationRecordsNoEvent(): void
    {
        $api = UserApi::migrated();
        $api->register('ada@example.com');

        try {
            $api->register('ada@example.com');
        } catch (EmailTaken) {
            self::assertCount(1, $api->events->events);
        }
    }
}
