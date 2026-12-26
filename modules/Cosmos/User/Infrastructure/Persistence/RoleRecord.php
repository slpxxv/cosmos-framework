<?php

declare(strict_types=1);

namespace Cosmos\User\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property bool $all_resources
 * @property list<string> $resources
 */
final class RoleRecord extends Model
{
    protected $table = 'admin_roles';

    protected $fillable = ['name', 'all_resources', 'resources'];

    protected $casts = ['all_resources' => 'boolean', 'resources' => 'array'];

    /** @return HasMany<AdminUserRecord, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(AdminUserRecord::class, 'role_id');
    }
}
