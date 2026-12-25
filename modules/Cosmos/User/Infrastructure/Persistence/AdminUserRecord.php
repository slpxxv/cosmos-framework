<?php

declare(strict_types=1);

namespace Cosmos\User\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $role_id
 * @property string $name
 * @property string $email
 * @property bool $is_active
 * @property ?string $locale
 * @property ?Carbon $last_login_at
 */
final class AdminUserRecord extends Authenticatable
{
    protected $table = 'admin_users';

    protected $fillable = ['role_id', 'name', 'email', 'is_active', 'locale'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_active' => 'boolean',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
    ];

    /** @return BelongsTo<RoleRecord, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(RoleRecord::class, 'role_id');
    }
}
