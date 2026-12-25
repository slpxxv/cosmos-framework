<?php

declare(strict_types=1);

namespace Cosmos\User\UI\Console;

use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\RoleRecord;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

final class CreateAdminCommand extends Command
{
    protected $signature = 'cosmos:admin:create
        {email}
        {--name= : Display name (defaults to the email)}
        {--password= : Password (asked for when omitted)}
        {--role= : Role name (defaults to the first full-access role)}';

    protected $description = 'Create an admin user';

    public function handle(SaveAdminUser $save): int
    {
        $role = $this->option('role')
            ? RoleRecord::query()->where('name', $this->option('role'))->first()
            : RoleRecord::query()->where('all_resources', true)->orderBy('id')->first();

        if ($role === null) {
            $this->error('Role not found.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Password');
        $validator = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', Password::defaults()]],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first('password'));

            return self::FAILURE;
        }

        $email = (string) $this->argument('email');

        try {
            $user = $save->handle(new AdminUserData(
                id: null,
                name: $this->option('name') ?: $email,
                email: $email,
                roleId: $role->id,
                password: $password,
            ));
        } catch (DomainException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Admin user {$user->email()} created with role \"{$role->name}\".");

        return self::SUCCESS;
    }
}
