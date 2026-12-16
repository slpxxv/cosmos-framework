<?php

declare(strict_types=1);

namespace Cosmos\User\Application\Service;

use Cosmos\Email\Application\Service\EmailSender;
use Cosmos\User\Domain\Repository\AdminUserRepository;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;

final readonly class AdminPasswordRecovery
{
    public function __construct(
        private PasswordBrokerFactory $brokers,
        private AdminUserRepository $users,
        private EmailSender $emails,
    ) {}

    public function sendLink(string $email): void
    {
        $this->brokers->broker('admin_users')->sendResetLink(
            ['email' => mb_strtolower(trim($email)), 'is_active' => true],
            function ($user, string $token): void {
                $this->emails->send('admin_reset_password', $user->email, [
                    'name' => $user->name,
                    'reset_url' => rtrim((string) config('app.url'), '/')
                        .route('admin.password.reset', ['token' => $token, 'email' => $user->email], false),
                    'minutes' => (int) config('auth.passwords.admin_users.expire'),
                ]);
            },
        );
    }

    public function reset(string $email, string $token, string $password): bool
    {
        $status = $this->brokers->broker('admin_users')->reset(
            ['email' => mb_strtolower(trim($email)), 'token' => $token, 'password' => $password, 'is_active' => true],
            function ($record, string $password): void {
                $user = $this->users->find($record->id);
                $this->users->save($user, $password);
                $this->emails->send('password_changed', $user->email(), ['name' => $user->name()]);
            },
        );

        return $status === PasswordBroker::PASSWORD_RESET;
    }
}
