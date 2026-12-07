<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Layout;

final class PageHead
{
    public string $title = '';

    public ?string $canonical = null;

    /** @var array<string, array<string, string>> */
    public array $css = [];

    /** @var array<string, array<string, string>> */
    public array $scripts = [];

    /** @var array<string, string> */
    public array $meta = [];

    /** @var list<string> */
    public array $bodyClasses = [];

    public function addBodyClass(string ...$classes): void
    {
        foreach ($classes as $class) {
            if ($class !== '' && ! in_array($class, $this->bodyClasses, true)) {
                $this->bodyClasses[] = $class;
            }
        }
    }

    public function removeAsset(string $src): void
    {
        unset($this->css[$src], $this->scripts[$src]);
    }
}
