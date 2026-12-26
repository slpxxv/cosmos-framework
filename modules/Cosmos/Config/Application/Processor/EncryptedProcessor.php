<?php

declare(strict_types=1);

namespace Cosmos\Config\Application\Processor;

use Cosmos\Config\Domain\Source\ValueProcessor;
use Cosmos\Config\Domain\Structure\Field;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\StringEncrypter;

final readonly class EncryptedProcessor implements ValueProcessor
{
    public const string MASK = '******';

    public function __construct(private StringEncrypter $encrypter) {}

    public function beforeSave(mixed $value, Field $field, ?string $current): ?string
    {
        if ($value === self::MASK || ($value === null && $current !== null)) {
            return $current;
        }

        return $value === null || $value === '' ? null : $this->encrypter->encryptString((string) $value);
    }

    public function afterLoad(?string $stored, Field $field): mixed
    {
        if ($stored === null || $stored === '') {
            return null;
        }

        try {
            return $this->encrypter->decryptString($stored);
        } catch (DecryptException) {
            return null;
        }
    }
}
