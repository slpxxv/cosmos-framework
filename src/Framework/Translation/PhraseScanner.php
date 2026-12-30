<?php

declare(strict_types=1);

namespace Cosmos\Framework\Translation;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Finds the phrases written out in PHP, Blade and layout files: __(), trans(), trans_choice(),
 *
 * @lang(), TranslatableException::because() and "$t". Text built at run time is not found.
 */
final class PhraseScanner
{
    private const string LITERAL = '(\'(?:[^\'\\\\]|\\\\.)*+\'|"(?:[^"\\\\$]|\\\\.)*+")';

    private const string CALL = '/(?:(?<![\w>$:])(?:__|trans|trans_choice|@lang)|::because)\(\s*'.self::LITERAL.'\s*[,)]/s';

    private const string LAYOUT = '/"\$t"\s*:\s*("(?:[^"\\\\]|\\\\.)*+")/';

    private const array SKIPPED = ['node_modules', 'vendor', 'Tests', 'tests'];

    /**
     * @param  list<string>  $directories
     * @return list<string> sorted, without duplicates
     */
    public function scan(array $directories): array
    {
        $phrases = [];
        foreach ($directories as $directory) {
            if (! is_dir($directory)) {
                continue;
            }
            foreach ($this->files($directory) as $file) {
                foreach ($this->phrasesOf($file) as $phrase) {
                    $phrases[$phrase] = true;
                }
            }
        }
        $phrases = array_map(strval(...), array_keys($phrases));
        sort($phrases);

        return $phrases;
    }

    /** @return iterable<SplFileInfo> */
    private function files(string $directory): iterable
    {
        $filter = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            fn (SplFileInfo $file) => $file->isDir()
                ? ! in_array($file->getFilename(), self::SKIPPED, true)
                : in_array($file->getExtension(), ['php', 'json'], true),
        );

        return new RecursiveIteratorIterator($filter);
    }

    /** @return list<string> */
    private function phrasesOf(SplFileInfo $file): array
    {
        $content = (string) file_get_contents($file->getPathname());
        $json = $file->getExtension() === 'json';
        preg_match_all($json ? self::LAYOUT : self::CALL, $content, $matches);

        $phrases = [];
        foreach ($matches[1] as $literal) {
            $phrase = match (true) {
                $json => (string) json_decode($literal),
                $literal[0] === "'" => str_replace(['\\\\', "\\'"], ['\\', "'"], substr($literal, 1, -1)),
                default => stripcslashes(substr($literal, 1, -1)),
            };
            // Keys of group files ("validation.required") are listed from the files themselves.
            if ($phrase !== '' && preg_match('/^([A-Za-z0-9_-]+::.*|[a-z_]+(\.[a-z0-9_]+)+)$/', $phrase) !== 1) {
                $phrases[] = $phrase;
            }
        }

        return $phrases;
    }
}
