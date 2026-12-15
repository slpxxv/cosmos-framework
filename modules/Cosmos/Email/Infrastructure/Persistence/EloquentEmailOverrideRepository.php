<?php

declare(strict_types=1);

namespace Cosmos\Email\Infrastructure\Persistence;

use Cosmos\Email\Domain\Model\EmailOverride;
use Cosmos\Email\Domain\Repository\EmailOverrideRepository;

final class EloquentEmailOverrideRepository implements EmailOverrideRepository
{
    public function find(string $code): ?EmailOverride
    {
        $record = EmailTemplateRecord::query()->find($code);

        return $record === null ? null : EmailOverride::fromSnapshot([
            'code' => $record->code, 'subject' => $record->subject, 'body' => $record->body,
        ]);
    }

    public function save(EmailOverride $override): void
    {
        EmailTemplateRecord::query()->updateOrCreate(['code' => $override->code], $override->snapshot());
    }

    public function delete(string $code): void
    {
        EmailTemplateRecord::query()->whereKey($code)->delete();
    }
}
