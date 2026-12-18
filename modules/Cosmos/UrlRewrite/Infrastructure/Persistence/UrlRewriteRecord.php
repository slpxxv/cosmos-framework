<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

final class UrlRewriteRecord extends Model
{
    protected $table = 'url_rewrites';

    protected $fillable = ['path', 'entity_type', 'entity_id', 'redirect_to', 'status'];

    protected $casts = ['entity_id' => 'integer', 'status' => 'integer'];
}
