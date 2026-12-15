<?php

declare(strict_types=1);

namespace Cosmos\Email\Application\Service;

use Cosmos\Email\Domain\Model\EmailOverride;
use Cosmos\Email\Domain\Repository\EmailOverrideRepository;
use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\DesignContext;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;
use Illuminate\Support\HtmlString;

final readonly class EmailRenderer
{
    public function __construct(
        private EmailCatalog $catalog,
        private EmailOverrideRepository $overrides,
        private DesignContext $design,
        private FileResolver $files,
        private TemplateEngine $engine,
        private ScopeConfig $config,
    ) {}

    /**
     * @param  array<string, string|int>  $variables
     * @return array{subject: string, html: string}
     */
    public function render(string $code, array $variables): array
    {
        $email = $this->catalog->get($code);
        $override = $this->overrides->find($code);
        $variables['site_name'] = (string) $this->config->getValue('general/site/name');

        $area = $this->design->area();
        $this->design->setArea(Area::Frontend);
        try {
            $content = $override === null
                ? $this->engine->render($this->files->template($email->template), $variables)
                : $this->toHtml(EmailOverride::fill($override->body, array_map(fn ($value) => e($value), $variables)), $override);
            $html = $this->engine->render($this->files->template('Cosmos_Email::email/layout'), [
                'content' => new HtmlString($content),
                'site_name' => $variables['site_name'],
            ]);
        } finally {
            $this->design->setArea($area);
        }

        $subject = EmailOverride::fill($override?->subject ?? __($email->subject), $variables);

        return ['subject' => trim((string) preg_replace('/\s+/', ' ', $subject)), 'html' => $html];
    }

    private function toHtml(string $filled, EmailOverride $override): string
    {
        $escaped = htmlspecialchars(htmlspecialchars_decode($filled, ENT_QUOTES), ENT_QUOTES, 'UTF-8');
        $linked = preg_replace('#https?://[^\s<]+?(?=[.,;:!?)]*(\s|$))#i', '<a href="$0">$0</a>', $escaped);

        return implode('', array_map(
            fn (string $paragraph) => '<p>'.nl2br($paragraph, false).'</p>',
            preg_split('/\n{2,}/', (string) $linked) ?: [],
        ));
    }
}
