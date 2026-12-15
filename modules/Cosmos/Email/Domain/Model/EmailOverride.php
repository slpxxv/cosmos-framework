<?php

declare(strict_types=1);

namespace Cosmos\Email\Domain\Model;

use Cosmos\Email\Domain\Exception\InvalidEmailTemplate;

final class EmailOverride
{
    private const string PLACEHOLDER = '/\{\{\s*([a-z0-9_]+)\s*\}\}/';

    private function __construct(
        public readonly string $code,
        public readonly string $subject,
        public readonly string $body,
    ) {}

    public static function write(EmailDefinition $definition, string $subject, string $body): self
    {
        $subject = trim($subject);
        $body = trim(str_replace("\r", '', $body));
        if ($subject === '' || mb_strlen($subject) > 191 || $body === '') {
            throw new InvalidEmailTemplate('An e-mail needs a subject of up to 191 characters and a text.');
        }

        preg_match_all(self::PLACEHOLDER, $subject.' '.$body, $used);
        $known = [...$definition->variables, 'site_name'];
        if (($unknown = array_diff($used[1], $known)) !== []) {
            throw new InvalidEmailTemplate(sprintf('Unknown placeholder: %s. Available: %s.', implode(', ', $unknown), implode(', ', $known)));
        }
        preg_match_all(self::PLACEHOLDER, $body, $inBody);
        if (($missing = array_diff($definition->required, $inBody[1])) !== []) {
            throw new InvalidEmailTemplate(sprintf('The text must contain {{ %s }}.', implode(' }}, {{ ', $missing)));
        }

        return new self($definition->code, $subject, $body);
    }

    /** @return array{code: string, subject: string, body: string} */
    public function snapshot(): array
    {
        return ['code' => $this->code, 'subject' => $this->subject, 'body' => $this->body];
    }

    /** @param array{code: string, subject: string, body: string} $data */
    public static function fromSnapshot(array $data): self
    {
        return new self($data['code'], $data['subject'], $data['body']);
    }

    /** @param array<string, string|int> $values */
    public static function fill(string $text, array $values): string
    {
        return (string) preg_replace_callback(self::PLACEHOLDER, fn (array $m) => (string) ($values[$m[1]] ?? ''), $text);
    }
}
