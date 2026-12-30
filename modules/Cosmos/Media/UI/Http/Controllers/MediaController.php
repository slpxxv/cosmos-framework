<?php

declare(strict_types=1);

namespace Cosmos\Media\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Form\FormHandler;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use Cosmos\Media\Application\Service\ManageMedia;
use Cosmos\Media\Application\Service\UploadMedia;
use Cosmos\Media\Domain\Exception\InvalidMedia;
use Cosmos\Media\Domain\Repository\MediaRepository;
use Cosmos\Media\Domain\Repository\MediaStorage;
use Cosmos\Media\UI\Form\MediaForm;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class MediaController
{
    private const string MENU = 'Cosmos_Media::library';

    public function __construct(private Messages $messages, private MediaRepository $media) {}

    public function index(): Page
    {
        return AdminPage::make('admin_media_index', __('Media'), self::MENU);
    }

    public function store(Request $request, UploadMedia $upload): RedirectResponse
    {
        $request->validate(['files' => ['required', 'array', 'max:20'], 'files.*' => ['file']]);

        $added = 0;
        foreach ($request->file('files') as $file) {
            try {
                $upload->handle($file->getRealPath(), $file->getClientOriginalName());
                $added++;
            } catch (DomainException $e) {
                $this->messages->error($file->getClientOriginalName().': '.($e instanceof InvalidMedia ? $e->translated() : $e->getMessage()));
            }
        }
        if ($added > 0) {
            $this->messages->success(__('Files uploaded: :count', ['count' => $added]));
        }

        return redirect()->route('admin.media.index');
    }

    public function edit(MediaStorage $storage, int $media): Page
    {
        $file = $this->media->find($media) ?? abort(404);

        return AdminPage::make('admin_media_edit', $file->name(), self::MENU)
            ->with(['media' => $file, 'url' => $storage->url($file)])
            ->tap(function (Layout $layout) use ($media): void {
                $layout->getBlock('media.form')?->setData(['record_id' => $media, 'action' => route('admin.media.update', $media), 'method' => 'PUT']);
                $layout->getBlock('media.delete')?->setData('url', route('admin.media.destroy', $media));
            });
    }

    public function update(Request $request, FormHandler $forms, MediaForm $form, int $media): RedirectResponse
    {
        try {
            $forms->submit($form, $media, $request->all());
        } catch (DomainException $e) {
            $this->messages->exception($e);

            return back()->withInput();
        }
        $this->messages->success(__('File was saved.'));

        return redirect()->route('admin.media.edit', $media);
    }

    public function destroy(ManageMedia $manage, int $media): RedirectResponse
    {
        $manage->delete($media);
        $this->messages->success(__('File was deleted.'));

        return redirect()->route('admin.media.index');
    }
}
