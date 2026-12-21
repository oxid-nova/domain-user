<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Storage;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\ParameterType;
use OxidNova\Domain\User\EmailTaken;
use OxidNova\Domain\User\Event\CustomerCreated;
use OxidNova\Domain\User\Password;
use OxidNova\Domain\User\Registration;
use OxidNova\Domain\User\User;
use OxidNova\Domain\User\UserProfile;
use OxidNova\KernelContracts\EventRecorder;

/**
 * Writes a new user and its event in one database transaction. Inside the transaction of a request this is
 * a savepoint: a refused registration leaves the transaction of the caller in order.
 */
final readonly class NewUser
{
    public function __construct(private Connection $connection, private EventRecorder $events)
    {
    }

    /**
     * The unique index on the e-mail address decides between two registrations at the same time.
     *
     * @throws EmailTaken
     */
    public function write(Registration $registration): User
    {
        $profile = new UserProfile($registration->firstName, $registration->lastName, null, null, null);
        $user = new User(UserIds::create(), null, $registration->email, true, $profile, [], [], null);
        $hash = Password::hash($registration->password);
        try {
            $this->connection->transactional(function () use ($user, $hash): void {
                $this->insert($user, $hash);
                $this->events->record(CustomerCreated::TYPE, CustomerCreated::VERSION, CustomerCreated::payload($user));
            });
        } catch (UniqueConstraintViolationException) {
            throw new EmailTaken();
        }

        return $user;
    }

    private function insert(User $user, string $hash): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->connection->insert('user_users', [
            'public_id' => $user->id,
            'email' => $user->email,
            'password_hash' => $hash,
            'first_name' => $user->profile->firstName,
            'last_name' => $user->profile->lastName,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], ['active' => ParameterType::BOOLEAN]);
    }
}
