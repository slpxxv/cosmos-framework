<?php

declare(strict_types=1);

namespace Cosmos\Email\Infrastructure\Mail;

use Illuminate\Mail\Mailable;
use Symfony\Component\Mime\Email;

final class TemplatedMail extends Mailable
{
    public function __construct(private readonly string $title, private readonly string $body) {}

    public function build(): self
    {
        return $this->subject($this->title)
            ->html($this->body)
            ->withSymfonyMessage(fn (Email $message) => $message->text($this->plainText()));
    }

    private function plainText(): string
    {
        $text = (string) preg_replace('#<(style|head)\b.*?</\1>#is', '', $this->body);
        $text = (string) preg_replace_callback(
            '#<a\b[^>]*href="([^"]*)"[^>]*>(.*?)</a>#is',
            fn (array $m) => strip_tags($m[2]) === $m[1] ? $m[1] : strip_tags($m[2]).': '.$m[1],
            $text,
        );
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace(['/^[ \t]+/m', '/\n{3,}/'], ['', "\n\n"], $text));
    }
}
