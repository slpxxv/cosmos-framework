<?php

declare(strict_types=1);

namespace Cosmos\Media\UI\Form;

use Cosmos\Backend\UI\Form\FormDefinition;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Media\Application\Service\ManageMedia;
use Cosmos\Media\Domain\Repository\MediaRepository;
use LogicException;

final class MediaForm extends FormDefinition
{
    public function __construct(
        private readonly MediaRepository $media,
        private readonly ManageMedia $manage,
    ) {}

    public function id(): string
    {
        return 'media-form';
    }

    public function title(): string
    {
        return __('File');
    }

    public function fields(?int $id): array
    {
        return [
            FormField::make('name', __('Name'))->rules(['required', 'string', 'max:191']),
            FormField::make('alt', __('Alternative text'))->rules(['nullable', 'string', 'max:255'])
                ->comment(__('Read aloud to people who cannot see the image.')),
        ];
    }

    public function load(?int $id): array
    {
        return ($id === null ? null : $this->media->find($id)?->snapshot()) ?? [];
    }

    public function save(?int $id, array $data): int
    {
        return $this->manage->describe(
            $id ?? throw new LogicException('Files are created by uploading.'),
            $data['name'],
            (string) ($data['alt'] ?? ''),
        )->id;
    }
}
