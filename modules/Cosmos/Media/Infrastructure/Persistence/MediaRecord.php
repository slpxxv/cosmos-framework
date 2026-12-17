<?php

declare(strict_types=1);

namespace Cosmos\Media\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

final class MediaRecord extends Model
{
    protected $table = 'media';

    protected $fillable = ['path', 'name', 'mime', 'size', 'width', 'height', 'alt'];

    protected $casts = ['size' => 'integer', 'width' => 'integer', 'height' => 'integer'];
}
