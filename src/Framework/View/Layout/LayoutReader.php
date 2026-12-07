<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Layout;

use Cosmos\Framework\View\Element\Template;

final class LayoutReader
{
    /** @var list<array<string, ?string>> */
    private array $moves = [];

    /** @var list<string> */
    private array $removals = [];

    /** @param list<array<string, mixed>> $docs */
    public function read(array $docs, Structure $structure, PageHead $head): void
    {
        $this->moves = [];
        $this->removals = [];

        foreach ($docs as $doc) {
            $this->apply($doc, $structure, $head);
        }

        foreach ($this->moves as $move) {
            $structure->move($move['element'], $move['to'], $move['as'] ?? null, $move['before'] ?? null, $move['after'] ?? null);
        }
        foreach ($this->removals as $name) {
            $structure->remove($name);
        }
    }

    /** @param array<string, mixed> $doc */
    private function apply(array $doc, Structure $structure, PageHead $head): void
    {
        $this->head($doc['head'] ?? [], $head);
        if (isset($doc['body']['class'])) {
            $head->addBodyClass(...preg_split('/\s+/', trim((string) $doc['body']['class'])) ?: []);
        }

        foreach ($doc['structure'] ?? [] as $element) {
            $this->element($element, null, $structure);
        }
        foreach ($doc['into'] ?? [] as $parent => $elements) {
            foreach ($elements as $element) {
                $this->element($element, (string) $parent, $structure);
            }
        }
        foreach ($doc['set'] ?? [] as $name => $changes) {
            $structure->update((string) $name, $this->attributes($changes));
        }
        foreach ($doc['move'] ?? [] as $move) {
            $this->moves[] = $move;
        }
        foreach ($doc['remove'] ?? [] as $name) {
            $this->removals[] = (string) $name;
        }
    }

    /** @param array<string, mixed> $element */
    private function element(array $element, ?string $parent, Structure $structure): void
    {
        $isContainer = isset($element['container']);
        $name = (string) ($element['container'] ?? $element['block']);
        $attributes = $this->attributes($element);
        unset($attributes['container'], $attributes['block'], $attributes['children']);

        if (! $isContainer) {
            $attributes['class'] ??= Template::class;
            $attributes['arguments'] ??= [];
        }

        $structure->declare($name, $isContainer ? Structure::CONTAINER : Structure::BLOCK, $parent, $attributes);

        foreach ($element['children'] ?? [] as $child) {
            $this->element($child, $name, $structure);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $attributes = $data;
        unset($attributes['html'], $attributes['args']);

        foreach (['tag' => 'htmlTag', 'class' => 'htmlClass', 'id' => 'htmlId'] as $key => $attribute) {
            if (isset($data['html'][$key])) {
                $attributes[$attribute] = (string) $data['html'][$key];
            }
        }
        if (array_key_exists('args', $data)) {
            $attributes['arguments'] = Arguments::normalize((array) $data['args']);
        }
        foreach (['display', 'renderEmpty'] as $flag) {
            if (is_bool($attributes[$flag] ?? null)) {
                $attributes[$flag] = $attributes[$flag] ? 'true' : 'false';
            }
        }

        return $attributes;
    }

    /** @param array<string, mixed> $data */
    private function head(array $data, PageHead $head): void
    {
        if (isset($data['title'])) {
            $head->title = (string) $data['title'];
        }
        foreach (['css' => 'css', 'scripts' => 'scripts'] as $key => $property) {
            foreach ($data[$key] ?? [] as $asset) {
                $asset = is_string($asset) ? ['src' => $asset] : $asset;
                $src = (string) $asset['src'];
                unset($asset['src']);
                $attributes = [];
                foreach ($asset as $attribute => $value) {
                    if ($value === false) {
                        continue;
                    }
                    $attributes[$attribute] = $value === true ? $attribute : (string) $value;
                }
                $head->{$property}[$src] = $attributes;
            }
        }
        foreach ($data['meta'] ?? [] as $name => $content) {
            $head->meta[(string) $name] = (string) $content;
        }
        foreach ($data['remove'] ?? [] as $src) {
            $head->removeAsset((string) $src);
        }
    }
}
