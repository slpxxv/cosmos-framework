<?php

declare(strict_types=1);

namespace Cosmos\User\Infrastructure\Persistence;

use Cosmos\User\Domain\Model\AdminUser;
use Cosmos\User\Domain\Repository\AdminUserRepository;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

final class EloquentAdminUserRepository implements AdminUserRepository
{
    public function find(int $id): ?AdminUser
    {
        $record = AdminUserRecord::query()->find($id);

        return $record ? $this->toDomain($record) : null;
    }

    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        return AdminUserRecord::query()
            ->where('email', mb_strtolower(trim($email)))
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    public function save(AdminUser $user, ?string $plainPassword = null): AdminUser
    {
        $record = $user->id !== null ? AdminUserRecord::query()->findOrFail($user->id) : new AdminUserRecord;
        $record->fill(Arr::except($user->snapshot(), 'id'));
        if ($plainPassword !== null) {
            $record->password = $plainPassword;
            $record->setRememberToken(Str::random(60));
        }
        $record->save();

        return $this->toDomain($record);
    }

    public function delete(int $id): void
    {
        AdminUserRecord::query()->whereKey($id)->delete();
    }

    public function countActiveSuperusers(?int $exceptId = null, ?int $exceptRoleId = null): int
    {
        return AdminUserRecord::query()
            ->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('all_resources', true))
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->when($exceptRoleId !== null, fn ($q) => $q->where('role_id', '!=', $exceptRoleId))
            ->count();
    }

    private function toDomain(AdminUserRecord $record): AdminUser
    {
        return AdminUser::fromSnapshot([
            'id' => $record->id,
            'name' => $record->name,
            'email' => $record->email,
            'role_id' => $record->role_id,
            'is_active' => $record->is_active,
            'locale' => $record->locale,
        ]);
    }
}
