<?php

declare(strict_types=1);

namespace Cosmos\Email\Application\Service;

use Cosmos\Email\Infrastructure\Mail\TemplatedMail;
use Illuminate\Contracts\Mail\Mailer;

final readonly class EmailSender
{
    public function __construct(
        private EmailRenderer $renderer,
        private Mailer $mailer,
    ) {}

    /** @param array<string, string|int> $variables */
    public function send(string $code, string $to, array $variables = []): void
    {
        $email = $this->renderer->render($code, $variables);
        $this->mailer->to($to)->send(new TemplatedMail($email['subject'], $email['html']));
    }
}
