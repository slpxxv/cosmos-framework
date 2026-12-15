<?php

declare(strict_types=1);

namespace Cosmos\Email\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

final class EmailTemplateRecord extends Model
{
    protected $table = 'email_templates';

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['code', 'subject', 'body'];
}
