<?php

declare(strict_types=1);

namespace Cosmos\Translation\Tests;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Error\ErrorPage;
use Cosmos\Framework\Translation\PhraseScanner;
use Cosmos\Translation\Application\Service\SaveTranslation;
use Cosmos\User\Application\Service\SaveRole;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Tests\TestCase;

final class TranslationTest extends TestCase
{
    use RefreshDatabase;

    private const string INTRO = 'This page is rendered from the layout handle home_index_index of the Acme_Home module, in the active storefront theme.';

    public function test_the_administration_speaks_the_language_of_the_administrator(): void
    {
        $this->signInPolishAdmin();

        $this->get('/admin/users/create')->assertOk()
            ->assertSee($this->polish('New user'))->assertSee($this->polish('Interface language'))->assertSee($this->polish('Permissions'))
            ->assertSee('<html lang="pl">', false);
        $required = $this->polish('validation.required', ['attribute' => $this->polish('validation.attributes.name')]);
        $this->post('/admin/users', [])->assertSessionHasErrors(['name' => $required]);
    }

    public function test_errors_under_the_fields_of_forms_are_polish(): void
    {
        app()->setLocale('pl');
        $required = fn (string $field) => $this->polish('validation.required', ['attribute' => $this->polish("validation.attributes.{$field}")]);

        $this->post('/admin/login', [])->assertSessionHasErrors(['email' => $required('email'), 'password' => $required('password')]);
        $this->post('/admin/password/email', [])->assertSessionHasErrors(['email' => $required('email')]);
        $this->post('/admin/password/reset', [])->assertSessionHasErrors(['email' => $required('email'), 'password' => $required('password')]);
        $this->from('/admin/login')->followingRedirects()->post('/admin/login', ['email' => 'no@example.com', 'password' => 'wrong'])
            ->assertSee('id="email-error"', false)->assertSee($this->polish('The email or password is incorrect.'));

        $this->followRedirects = false;
        $this->signInPolishAdmin();
        $this->put('/admin/email-templates/anything', [])->assertSessionHasErrors(['subject' => $required('subject'), 'body' => $required('body')]);
    }

    public function test_a_broken_rule_is_shown_translated_and_logged_in_english(): void
    {
        $admin = $this->signInPolishAdmin();

        $this->delete("/admin/users/{$admin->id}")->assertRedirect();

        $this->assertSame($this->polish('You cannot delete your own account.'), session('cosmos.messages.0.text'));
    }

    public function test_error_pages_and_plural_forms_are_polish(): void
    {
        app()->setLocale('pl');

        $this->get('/no-such-page')->assertNotFound()
            ->assertSee($this->polish('Page not found'))->assertSee($this->polish('Error :code', ['code' => 404]));
        $phrase = '{1} 1 module|[2,*] :count modules';
        // Polish has a form for one, for 2-4 (also 22) and for the rest.
        [$one, $few, $many] = explode('|', $this->polish($phrase));
        $this->assertCount(3, array_unique([$one, $few, $many]));
        foreach ([1 => $one, 3 => $few, 5 => $many, 22 => $few] as $count => $form) {
            $this->assertSame(str_replace(':count', (string) $count, $form), trans_choice($phrase, $count));
        }
        $this->assertSame('1 module', trans_choice($phrase, 1, [], 'en'));
    }

    public function test_a_translation_of_the_panel_beats_the_file_until_it_is_removed(): void
    {
        $this->signInAdmin();
        $id = hash('sha256', 'Page not found');
        $file = $this->polish('Page not found');

        $this->get('/admin/translations?locale=pl&q='.urlencode(mb_strtoupper($file)))->assertOk()
            ->assertSee('Page not found')->assertSee($file)->assertSee('1 phrase');
        $this->get("/admin/translations/pl/{$id}")->assertOk()->assertSee($file)->assertDontSee('Restore original');

        $this->put("/admin/translations/pl/{$id}", ['value' => 'Nothing lives here'])
            ->assertRedirect("/admin/translations/pl/{$id}");
        $this->assertSame('Nothing lives here', $this->polish('Page not found'));
        $this->get("/admin/translations/pl/{$id}")->assertSee('Restore original')->assertSee($file);

        $this->delete("/admin/translations/pl/{$id}")->assertRedirect("/admin/translations/pl/{$id}");
        $this->assertSame($file, $this->polish('Page not found'));
        $this->assertDatabaseCount('translations', 0);
    }

    public function test_the_list_shows_what_is_missing_in_a_language(): void
    {
        $this->signInAdmin();

        $this->get('/admin/translations?locale=de&missing=1&q=Page+not+found')->assertOk()
            ->assertSee('Page not found')->assertSee('Missing');
        $this->get('/admin/translations?locale=pl&missing=1&q=Page+not+found')->assertOk()
            ->assertSee('No records match the current filters.');
        // Phrases of the application are found in its code.
        $this->get('/admin/translations?locale=pl&missing=1&q=Bundle+size')->assertOk()->assertSee('Bundle size analysis');

        $this->app->make(SaveTranslation::class)->save('de', 'Page not found', 'Seite nicht gefunden');
        $this->get('/admin/translations?locale=de&missing=1&q=Page+not+found')->assertSee('No records match');
    }

    public function test_a_message_of_laravel_can_be_changed(): void
    {
        app()->setLocale('pl');
        $this->app->make(SaveTranslation::class)->save('pl', 'validation.required', 'Fill in :attribute.');

        $this->assertSame('Fill in '.$this->polish('validation.attributes.name').'.', Validator::make([], ['name' => 'required'])->errors()->first('name'));
    }

    public function test_an_empty_translation_is_refused(): void
    {
        $this->signInAdmin();
        $id = hash('sha256', 'Page not found');

        $this->put("/admin/translations/pl/{$id}", ['value' => '  '])->assertSessionHasErrors('value');
        $this->get('/admin/translations/xx/'.$id)->assertNotFound();
        $this->get('/admin/translations/pl/'.str_repeat('0', 64))->assertNotFound();
        $this->assertDatabaseCount('translations', 0);
    }

    public function test_translating_needs_its_own_permission(): void
    {
        $role = $this->app->make(SaveRole::class)->handle(null, 'Translator', false, ['Cosmos_Translation::translations'])->id;
        $other = $this->app->make(SaveRole::class)->handle(null, 'Editor', false, ['Cosmos_Media::library'])->id;

        $this->signInAdmin('editor@example.com', $other);
        $this->get('/admin/translations')->assertForbidden();
        $this->put('/admin/translations/pl/'.hash('sha256', 'Save'), ['value' => 'x'])->assertForbidden();

        $this->flushSession();
        $this->signInAdmin('translator@example.com', $role);
        $this->get('/admin/translations')->assertOk();
    }

    public function test_saving_drops_cached_pages(): void
    {
        app()->setLocale('pl');
        $save = $this->app->make(SaveTranslation::class);

        $this->get('/')->assertHeader('X-Cosmos-Cache', 'MISS')->assertSee(self::INTRO);
        $this->get('/')->assertHeader('X-Cosmos-Cache', 'HIT');

        $save->save('pl', self::INTRO, 'A changed introduction.');
        $this->app->forgetScopedInstances();
        $this->get('/')->assertHeader('X-Cosmos-Cache', 'MISS')->assertSee('A changed introduction.')->assertDontSee(self::INTRO);

        $save->restore('pl', self::INTRO);
        $this->app->forgetScopedInstances();
        $this->get('/')->assertHeader('X-Cosmos-Cache', 'MISS')->assertSee(self::INTRO);
    }

    public function test_the_react_storefront_gets_the_translation(): void
    {
        config(['cosmos.frontend.renderer' => 'react']);
        $this->withoutVite();
        app()->setLocale('pl');
        $this->app->make(SaveTranslation::class)->save('pl', self::INTRO, 'A changed introduction.');

        $page = $this->get('/', ['X-Inertia' => 'true'])->assertOk()->getContent();

        $this->assertStringContainsString('A changed introduction.', (string) $page);
    }

    public function test_all_phrases_are_read_with_one_query_that_is_then_cached(): void
    {
        $this->signInPolishAdmin();
        DB::enableQueryLog();

        $this->get('/admin/dashboard')->assertOk();
        $this->assertCount(1, $this->translationQueries());

        DB::flushQueryLog();
        app('translator')->setLoaded([]);
        $this->get('/admin/dashboard')->assertOk();
        $this->assertCount(0, $this->translationQueries());

        $this->app->make(CacheManager::class)->setEnabled('translations', false);
        DB::flushQueryLog();
        app('translator')->setLoaded([]);
        $this->get('/admin/dashboard')->assertOk();
        $this->assertCount(1, $this->translationQueries());
        $this->app->make(CacheManager::class)->setEnabled('translations', true);
    }

    public function test_the_files_are_used_when_the_translations_cannot_be_read(): void
    {
        config(['app.debug' => false]);
        app()->setLocale('pl');
        Schema::drop('translations');
        Route::middleware('web')->get('/_crash', fn () => throw new RuntimeException('boom'));
        $file = $this->app->make('translation.loader')->fileLines('pl');

        $this->get('/_crash')->assertServerError()->assertSee($file['Something went wrong']);
        // Testbench has a 503 view of its own, so the page is rendered directly.
        app('translator')->setLoaded([]);
        $this->assertStringContainsString($file['Down for maintenance'], $this->app->make(ErrorPage::class)->render(503));
    }

    public function test_the_scanner_finds_written_out_phrases_only(): void
    {
        $directory = sys_get_temp_dir().'/cosmos-phrases-'.bin2hex(random_bytes(6));
        mkdir($directory);
        file_put_contents($directory.'/a.php', <<<'PHP'
            <?php
            __('It\'s here'); __("Line\n"); trans_choice('one|many', 2); __($variable); __('a.'.$x);
            __('validation.required'); InvalidThing::because('No :name.', []); $mail->__('method');
            PHP);
        file_put_contents($directory.'/b.json', '{"args": {"label": {"$t": "\u2190 Back"}}}');

        try {
            $found = $this->app->make(PhraseScanner::class)->scan([$directory]);
        } finally {
            unlink($directory.'/a.php');
            unlink($directory.'/b.json');
            rmdir($directory);
        }

        $this->assertSame(["It's here", "Line\n", 'No :name.', 'one|many', '← Back'], $found);
    }

    /** @param array<string, string|int> $replace */
    private function polish(string $key, array $replace = []): string
    {
        $text = (string) __($key, $replace, 'pl');
        $this->assertNotSame($key, $text);

        return $text;
    }

    private function signInPolishAdmin(): AdminUserRecord
    {
        $admin = $this->signInAdmin();
        $admin->forceFill(['locale' => 'pl'])->save();

        return $admin;
    }

    /** @return list<array<string, mixed>> */
    private function translationQueries(): array
    {
        return array_values(array_filter(DB::getQueryLog(), fn (array $query) => str_contains($query['query'], 'from "translations"')));
    }
}
