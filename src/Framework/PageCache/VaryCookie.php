<?php

declare(strict_types=1);

namespace Cosmos\Framework\PageCache;

final readonly class VaryCookie
{
    public const string NAME = 'cosmos_vary';

    public function __construct(private string $key) {}

    /** @param array<string, string> $segments */
    public function encode(array $segments, int $expiresAt): string
    {
        $payload = rtrim(strtr(base64_encode((string) json_encode([$segments, $expiresAt])), '+/', '-_'), '=');

        return $payload.'.'.$this->sign($payload);
    }

    /** @return array<string, string> */
    public function decode(mixed $value): array
    {
        if (! is_string($value) || ! str_contains($value, '.')) {
            return [];
        }
        [$payload, $signature] = explode('.', $value, 2);
        if (! hash_equals($this->sign($payload), $signature)) {
            return [];
        }
        $data = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true);

        return is_array($data) && ($data[1] ?? 0) >= time() ? (array) $data[0] : [];
    }

    private function sign(string $payload): string
    {
        return hash_hmac('sha256', 'cosmos-vary|'.$payload, $this->key);
    }
}
