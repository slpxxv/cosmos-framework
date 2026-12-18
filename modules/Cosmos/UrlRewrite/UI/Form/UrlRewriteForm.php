<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\UI\Form;

use Cosmos\Backend\UI\Form\FormDefinition;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\UrlRewrite\Application\Service\UrlRewriter;
use Cosmos\UrlRewrite\Domain\Repository\UrlRewriteRepository;

final class UrlRewriteForm extends FormDefinition
{
    public function __construct(
        private readonly UrlRewriteRepository $rewrites,
        private readonly UrlRewriter $rewriter,
    ) {}

    public function id(): string
    {
        return 'rewrite-form';
    }

    public function title(): string
    {
        return __('URL');
    }

    public function fields(?int $id): array
    {
        $path = FormField::make('path', __('Request path'))->rules(['required', 'string', 'max:191']);
        $current = $id === null ? null : $this->rewrites->find($id);
        if ($current !== null && ! $current->isRedirect()) {
            return [$path->comment(__('The old path will redirect to the new one.'))];
        }

        return [
            $path,
            FormField::make('redirect_to', __('Redirect to'))->rules(['required', 'string', 'max:2048'])
                ->comment(__('A path of this site or a full http(s) address.')),
            FormField::make('status', __('Type'))->type('select', [301 => __('Permanent (301)'), 302 => __('Temporary (302)')])->rules(['required']),
        ];
    }

    public function load(?int $id): array
    {
        return ($id === null ? null : $this->rewrites->find($id)?->snapshot()) ?? ['status' => 301];
    }

    public function save(?int $id, array $data): int
    {
        $current = $id === null ? null : $this->rewrites->find($id);
        if ($current !== null && ! $current->isRedirect()) {
            return $this->rewriter->assign($current->entityType(), $current->entityId(), $data['path'])->id;
        }

        return $this->rewriter->redirect($data['path'], $data['redirect_to'], (int) $data['status'], $id)->id;
    }
}
