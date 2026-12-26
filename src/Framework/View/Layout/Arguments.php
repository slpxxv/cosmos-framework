<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Layout;

final class Arguments
{
    private const array MARKERS = [
        '$t' => Argument::TRANSLATE,
        '$object' => Argument::OBJECT,
        '$config' => Argument::CONFIG,
        '$url' => Argument::URL,
    ];

    /**
     * @param  array<array-key, mixed>  $arguments
     * @return array<array-key, mixed>
     */
    public static function normalize(array $arguments): array
    {
        foreach ($arguments as $key => $value) {
            if (is_array($value)) {
                $arguments[$key] = self::marker($value) ?? self::normalize($value);
            }
        }

        return $arguments;
    }

    /** @param array<array-key, mixed> $value */
    private static function marker(array $value): ?Argument
    {
        foreach (self::MARKERS as $key => $type) {
            if (array_key_exists($key, $value)) {
                return new Argument($type, (string) $value[$key], array_map(strval(...), (array) ($value['params'] ?? [])));
            }
        }

        return null;
    }
}
