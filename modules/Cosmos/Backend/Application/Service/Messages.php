<?php

declare(strict_types=1);

namespace Cosmos\Backend\Application\Service;

use Cosmos\Framework\Translation\TranslatableException;
use Illuminate\Contracts\Session\Session;
use Throwable;

final readonly class Messages
{
    public const string SESSION_KEY = 'cosmos.messages';

    public function __construct(private Session $session) {}

    public function success(string $text): void
    {
        $this->add('success', $text);
    }

    public function error(string $text): void
    {
        $this->add('error', $text);
    }

    /** An error shown in the language of the administrator when the exception allows it. */
    public function exception(Throwable $e): void
    {
        $this->error($e instanceof TranslatableException ? $e->translated() : $e->getMessage());
    }

    public function warning(string $text): void
    {
        $this->add('warning', $text);
    }

    public function notice(string $text): void
    {
        $this->add('notice', $text);
    }

    /** @return list<array{type: string, text: string}> */
    public function pull(): array
    {
        return $this->session->pull(self::SESSION_KEY, []);
    }

    private function add(string $type, string $text): void
    {
        $messages = $this->session->get(self::SESSION_KEY, []);
        $messages[] = ['type' => $type, 'text' => $text];
        $this->session->put(self::SESSION_KEY, $messages);
    }
}
