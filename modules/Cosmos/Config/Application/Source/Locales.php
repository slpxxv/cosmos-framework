<?php

declare(strict_types=1);

namespace Cosmos\Config\Application\Source;

use Cosmos\Framework\Config\OptionSource;

final class Locales implements OptionSource
{
    private const array LOCALES = [
        'en' => 'English', 'pl' => 'Polski', 'de' => 'Deutsch', 'fr' => 'Français', 'es' => 'Español',
        'it' => 'Italiano', 'nl' => 'Nederlands', 'cs' => 'Čeština', 'uk' => 'Українська', 'pt' => 'Português',
    ];

    public function toOptions(): array
    {
        return self::LOCALES;
    }
}
