<?php

declare(strict_types=1);

namespace Cosmos\Translation\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $locale
 * @property string $phrase_hash
 * @property string $phrase
 * @property string $value
 */
final class TranslationRecord extends Model
{
    protected $table = 'translations';

    protected $fillable = ['locale', 'phrase_hash', 'phrase', 'value'];
}
