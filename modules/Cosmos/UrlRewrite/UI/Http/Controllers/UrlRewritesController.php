<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Form\FormHandler;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use Cosmos\UrlRewrite\Application\Service\UrlRewriter;
use Cosmos\UrlRewrite\Domain\Model\UrlRewrite;
use Cosmos\UrlRewrite\Domain\Repository\UrlRewriteRepository;
use Cosmos\UrlRewrite\UI\Form\UrlRewriteForm;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class UrlRewritesController
{
    private const string MENU = 'Cosmos_UrlRewrite::rewrites';

    public function __construct(private Messages $messages, private UrlRewriteRepository $rewrites) {}

    public function index(): Page
    {
        return AdminPage::make('admin_url_rewrites_index', __('URL rewrites'), self::MENU);
    }

    public function create(): Page
    {
        return $this->page(null);
    }

    public function edit(int $rewrite): Page
    {
        return $this->page($this->rewrites->find($rewrite) ?? abort(404));
    }

    public function store(Request $request, FormHandler $forms, UrlRewriteForm $form): RedirectResponse
    {
        return $this->save($request, $forms, $form, null);
    }

    public function update(Request $request, FormHandler $forms, UrlRewriteForm $form, int $rewrite): RedirectResponse
    {
        return $this->save($request, $forms, $form, $rewrite);
    }

    public function destroy(UrlRewriter $rewriter, int $rewrite): RedirectResponse
    {
        $rewriter->delete($rewrite);
        $this->messages->success(__('URL was deleted.'));

        return redirect()->route('admin.url-rewrites.index');
    }

    private function page(?UrlRewrite $rewrite): Page
    {
        return AdminPage::make('admin_url_rewrites_edit', $rewrite ? '/'.$rewrite->path() : __('New redirect'), self::MENU)
            ->tap(function (Layout $layout) use ($rewrite): void {
                $layout->getBlock('rewrite.form')?->setData([
                    'record_id' => $rewrite?->id,
                    'action' => $rewrite ? route('admin.url-rewrites.update', $rewrite->id) : route('admin.url-rewrites.store'),
                    'method' => $rewrite ? 'PUT' : 'POST',
                ]);
                $rewrite === null
                    ? $layout->structure()->remove('rewrite.delete')
                    : $layout->getBlock('rewrite.delete')?->setData('url', route('admin.url-rewrites.destroy', $rewrite->id));
            });
    }

    private function save(Request $request, FormHandler $forms, UrlRewriteForm $form, ?int $id): RedirectResponse
    {
        try {
            $saved = $forms->submit($form, $id, $request->all());
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back()->withInput();
        }
        $this->messages->success(__('URL was saved.'));

        return redirect()->route('admin.url-rewrites.edit', $saved);
    }
}
