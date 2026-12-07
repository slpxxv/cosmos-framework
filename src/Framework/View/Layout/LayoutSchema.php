<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Layout;

use Cosmos\Framework\View\Exception\ViewException;

final class LayoutSchema
{
    private const array ROOT = ['$schema', 'description', 'layout', 'update', 'head', 'body', 'structure', 'into', 'set', 'move', 'remove'];

    private const array HEAD = ['title', 'css', 'scripts', 'meta', 'remove'];

    private const array CONTAINER = ['container', 'html', 'label', 'as', 'before', 'after', 'renderEmpty', 'display', 'segment', 'children'];

    private const array BLOCK = ['block', 'class', 'template', 'component', 'args', 'as', 'before', 'after', 'ifconfig', 'acl', 'display', 'segment', 'children'];

    private const array SET = ['html', 'class', 'template', 'component', 'args', 'before', 'after', 'display', 'ifconfig', 'acl', 'segment', 'label'];

    private const array MOVE = ['element', 'to', 'as', 'before', 'after'];

    private const array HTML = ['tag', 'class', 'id'];

    /** @param array<string, mixed> $doc */
    public static function validate(array $doc, string $file): void
    {
        self::keys($doc, self::ROOT, 'root', $file);
        self::keys((array) ($doc['head'] ?? []), self::HEAD, 'head', $file);

        foreach (['update', 'remove', 'structure', 'move'] as $list) {
            if (isset($doc[$list]) && ! array_is_list($doc[$list])) {
                self::fail($file, "\"{$list}\" must be an array");
            }
        }

        foreach ($doc['structure'] ?? [] as $element) {
            self::element($element, $file);
        }
        foreach ($doc['into'] ?? [] as $target => $elements) {
            if (! is_array($elements) || ! array_is_list($elements)) {
                self::fail($file, "\"into.{$target}\" must be an array of elements");
            }
            foreach ($elements as $element) {
                self::element($element, $file);
            }
        }
        foreach ($doc['set'] ?? [] as $name => $changes) {
            self::keys((array) $changes, self::SET, "set.{$name}", $file);
            self::keys((array) ($changes['html'] ?? []), self::HTML, "set.{$name}.html", $file);
        }
        foreach ($doc['move'] ?? [] as $i => $move) {
            self::keys((array) $move, self::MOVE, "move[{$i}]", $file);
            if (! isset($move['element'], $move['to'])) {
                self::fail($file, "move[{$i}] needs \"element\" and \"to\"");
            }
        }
    }

    private static function element(mixed $element, string $file): void
    {
        if (! is_array($element) || (isset($element['container']) === isset($element['block']))) {
            self::fail($file, 'every element needs exactly one of "container" or "block": '.json_encode($element));
        }

        $name = $element['container'] ?? $element['block'];
        self::keys($element, isset($element['container']) ? self::CONTAINER : self::BLOCK, (string) $name, $file);
        self::keys((array) ($element['html'] ?? []), self::HTML, "{$name}.html", $file);

        foreach ($element['children'] ?? [] as $child) {
            self::element($child, $file);
        }
    }

    /** @param list<string> $allowed */
    private static function keys(array $data, array $allowed, string $where, string $file): void
    {
        $unknown = array_diff(array_keys($data), $allowed);
        if ($unknown !== []) {
            self::fail($file, sprintf('unknown key(s) %s in %s (allowed: %s)', implode(', ', $unknown), $where, implode(', ', $allowed)));
        }
    }

    private static function fail(string $file, string $message): never
    {
        throw new ViewException(sprintf('Invalid layout %s: %s', $file, $message));
    }
}
