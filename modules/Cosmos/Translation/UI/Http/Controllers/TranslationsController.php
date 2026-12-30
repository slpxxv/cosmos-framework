<?php

declare(strict_types=1);

namespace Cosmos\Translation\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Config\Application\Source\Locales;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use Cosmos\Translation\Application\Service\Phrase;
use Cosmos\Translation\Application\Service\PhraseCatalog;
use Cosmos\Translation\Application\Service\SaveTranslation;
use Cosmos\Translation\Domain\Exception\InvalidTranslation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class TranslationsController
{
    private const string MENU = 'Cosmos_Translation::translations';

    private const int PER_PAGE = 50;

    public function __construct(
        private Messages $messages,
        private PhraseCatalog $catalog,
        private SaveTranslation $translations,
        private Locales $locales,
    ) {}

    public function index(Request $request): Page
    {
        $languages = $this->locales->toOptions();
        $locale = $request->string('locale')->value();
        $locale = isset($languages[$locale]) ? $locale : (isset($languages[app()->getLocale()]) ? app()->getLocale() : 'en');
        $keyword = trim($request->string('q')->value());
        $missing = $request->boolean('missing');

        $phrases = $this->catalog->forLocale($locale);
        if ($missing) {
            $phrases = array_filter($phrases, fn (Phrase $phrase) => $phrase->missing);
        }
        if ($keyword !== '') {
            $needle = mb_strtolower($keyword);
            $phrases = array_filter($phrases, fn (Phrase $phrase) => str_contains(
                mb_strtolower(implode("\n", [$phrase->key, $phrase->source, $phrase->file, $phrase->custom])),
                $needle,
            ));
        }

        $page = max(1, $request->integer('page', 1));
        $rows = new LengthAwarePaginator(
            array_slice(array_values($phrases), ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            count($phrases),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return AdminPage::make('admin_translations_index', __('Translations'), self::MENU)->with([
            'rows' => $rows,
            'languages' => $languages,
            'locale' => $locale,
            'keyword' => $keyword,
            'missing' => $missing,
        ]);
    }

    public function edit(string $locale, string $phrase): Page
    {
        $found = $this->phrase($locale, $phrase);

        return AdminPage::make('admin_translations_edit', __('Edit translation'), self::MENU)
            ->with(['phrase' => $found, 'locale' => $locale, 'language' => $this->locales->toOptions()[$locale]])
            ->tap(function (Layout $layout) use ($locale, $found): void {
                $layout->getBlock('translation.back')?->setData('url', route('admin.translations.index', ['locale' => $locale]));
                $found->custom === null
                    ? $layout->structure()->remove('translation.reset')
                    : $layout->getBlock('translation.reset')?->setData('url', route('admin.translations.destroy', [$locale, $found->id]));
            });
    }

    public function update(Request $request, string $locale, string $phrase): RedirectResponse
    {
        $found = $this->phrase($locale, $phrase);
        $value = (string) $request->validate(['value' => ['required', 'string']])['value'];

        try {
            $this->translations->save($locale, $found->key, $value);
        } catch (InvalidTranslation $e) {
            $this->messages->exception($e);

            return back()->withInput();
        }
        $this->messages->success(__('Translation was saved.'));

        return redirect()->route('admin.translations.edit', [$locale, $phrase]);
    }

    public function destroy(string $locale, string $phrase): RedirectResponse
    {
        $found = $this->phrase($locale, $phrase);
        $this->translations->restore($locale, $found->key);
        $this->messages->success(__('The text of the translation file is used again.'));

        // A phrase known only from the panel is gone with its translation.
        return $this->catalog->find($locale, $phrase) === null
            ? redirect()->route('admin.translations.index', ['locale' => $locale])
            : redirect()->route('admin.translations.edit', [$locale, $phrase]);
    }

    private function phrase(string $locale, string $id): Phrase
    {
        abort_unless(isset($this->locales->toOptions()[$locale]), 404);

        return $this->catalog->find($locale, $id) ?? abort(404);
    }
}
