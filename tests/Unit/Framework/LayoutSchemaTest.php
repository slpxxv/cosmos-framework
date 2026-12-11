<?php

declare(strict_types=1);

namespace Tests\Unit\Framework;

use Cosmos\Framework\View\Exception\ViewException;
use Cosmos\Framework\View\Layout\Argument;
use Cosmos\Framework\View\Layout\Arguments;
use Cosmos\Framework\View\Layout\LayoutReader;
use Cosmos\Framework\View\Layout\LayoutSchema;
use Cosmos\Framework\View\Layout\PageHead;
use Cosmos\Framework\View\Layout\Structure;
use PHPUnit\Framework\TestCase;

final class LayoutSchemaTest extends TestCase
{
    public function test_typos_are_reported_with_file_and_location(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Invalid layout x.json: unknown key(s) tempalte in hello');

        LayoutSchema::validate(['into' => ['content' => [['block' => 'hello', 'tempalte' => 'A_B::c']]]], 'x.json');
    }

    public function test_element_needs_container_or_block(): void
    {
        $this->expectExceptionMessage('exactly one of "container" or "block"');

        LayoutSchema::validate(['structure' => [['name' => 'root']]], 'x.json');
    }

    public function test_argument_markers(): void
    {
        $args = Arguments::normalize([
            'plain' => 'text',
            'label' => ['$t' => 'Save'],
            'list' => ['a', ['$config' => 'general/site/name']],
            'link' => ['$url' => 'admin.users.edit', 'params' => ['user' => 1]],
        ]);

        $this->assertSame('text', $args['plain']);
        $this->assertEquals(new Argument(Argument::TRANSLATE, 'Save'), $args['label']);
        $this->assertEquals(new Argument(Argument::CONFIG, 'general/site/name'), $args['list'][1]);
        $this->assertEquals(new Argument(Argument::URL, 'admin.users.edit', ['user' => '1']), $args['link']);
    }

    public function test_reader_builds_structure_and_head(): void
    {
        $structure = new Structure;
        $head = new PageHead;

        (new LayoutReader)->read([
            ['structure' => [['container' => 'root', 'children' => [['container' => 'main', 'html' => ['tag' => 'main', 'class' => 'm']]]]]],
            [
                'head' => ['title' => 'T', 'scripts' => [['src' => 'A_B::x.js', 'defer' => true]]],
                'body' => ['class' => 'one two'],
                'into' => ['main' => [['block' => 'b1'], ['block' => 'b0', 'before' => '-']]],
                'set' => ['main' => ['html' => ['class' => 'changed']], 'b1' => ['display' => false]],
                'move' => [['element' => 'b0', 'to' => 'root']],
            ],
        ], $structure, $head);

        $this->assertSame(['main', 'b0'], $structure->children('root'));
        $this->assertSame(['b1'], $structure->children('main'));
        $this->assertSame('changed', $structure->attribute('main', 'htmlClass'));
        $this->assertSame('false', $structure->attribute('b1', 'display'));
        $this->assertSame(['defer' => 'defer'], $head->scripts['A_B::x.js']);
        $this->assertSame(['one', 'two'], $head->bodyClasses);
    }
}
