<?php

declare(strict_types=1);

namespace Cosmos\Config\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $scope
 * @property string $scope_id
 * @property string $path
 * @property ?string $value
 */
final class ConfigValueRecord extends Model
{
    public const null CREATED_AT = null;

    protected $table = 'config_values';

    protected $fillable = ['scope', 'scope_id', 'path', 'value'];
}
