<?php

declare(strict_types=1);

namespace Cosmos\Media\UI\Form;

use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Media\Infrastructure\Persistence\MediaRecord;

final class MediaField
{
    public static function make(string $name, string $label): FormField
    {
        $images = MediaRecord::query()->where('mime', 'like', 'image/%')->latest('id')->limit(500)->pluck('name', 'id')->all();

        return FormField::make($name, $label)->type('select', $images);
    }
}
