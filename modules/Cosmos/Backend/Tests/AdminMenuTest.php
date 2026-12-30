<?php

declare(strict_types=1);

namespace Cosmos\Backend\Tests;

use Cosmos\Backend\Application\Menu\MenuBuilder;
use Cosmos\Backend\Application\Menu\MenuItem;
use Cosmos\User\Application\Service\SaveRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sections_and_their_pages(): void
    {
        $this->signInAdmin();

        $this->assertSame([
            'Dashboard' => [],
            'Content' => ['Media'],
            'Access' => ['Users', 'Roles'],
            'Settings' => [
                'Configuration' => ['General', 'Design', 'SEO', 'Developer'],
                'Site' => ['Translations', 'URL rewrites'],
                'Mail' => ['E-mail templates'],
            ],
            'System' => ['Cache management', 'Modules'],
        ], $this->menu());
    }

    public function test_items_of_other_modules_stay_in_the_menu(): void
    {
        $this->useFixtureModules('menu');
        $this->signInAdmin();

        $menu = $this->menu();

        $this->assertSame(['Dashboard', 'Content', 'Acme shop', 'Access', 'Settings', 'System'], array_keys($menu));
        $this->assertSame(['Acme pages', 'Media'], $menu['Content']);
        $this->assertSame(['Acme orders'], $menu['Acme shop']);
        $this->assertSame(['Users', 'Roles', 'Permissions' => ['Acme invites']], $menu['Access']);
        $this->assertSame(['General', 'Design', 'SEO', 'Developer', 'Acme shipping'], $menu['Settings']['Configuration']);
        $this->assertSame(['Cache management', 'Modules', 'Acme health', 'Tools' => ['Acme report']], $menu['System']);
    }

    public function test_a_role_sees_only_the_sections_and_pages_it_may_open(): void
    {
        $this->useFixtureModules('menu');
        $this->createAdmin();
        $role = $this->app->make(SaveRole::class)->handle(null, 'Designers', false, [
            'Cosmos_Backend::system', 'Cosmos_Config::config', 'Cosmos_Theme::design', 'Cosmos_User::roles_manage', 'Acme_Legacy::pages',
        ]);
        $this->signInAdmin('designer@example.com', $role->id);

        $this->assertSame([
            'Content' => ['Acme pages'],
            'Access' => ['Roles'],
            'Settings' => ['Configuration' => ['Design']],
        ], $this->menu());
    }

    public function test_settings_sections_need_the_settings_permission(): void
    {
        $this->createAdmin();
        $role = $this->app->make(SaveRole::class)->handle(null, 'No settings', false, [
            'Cosmos_Backend::dashboard', 'Cosmos_Theme::design',
        ]);
        $this->signInAdmin('other@example.com', $role->id);

        $this->assertSame(['Dashboard' => []], $this->menu());
    }

    public function test_the_current_settings_section_is_marked(): void
    {
        $this->signInAdmin();

        $html = (string) $this->get('/admin/config/design')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '~<a\s+class="menu__link is-active"\s+href="'.preg_quote(route('admin.config.edit', 'design'), '~').'"~',
            $html,
        );
        preg_match('~<nav class="menu".*?</nav>~s', $html, $nav);
        $this->assertSame(1, substr_count($nav[0], 'aria-current="page"'));
        $this->assertStringNotContainsString('section-tabs', $html);
    }

    /** @return array<int|string, mixed> the titles, nested as the menu shows them */
    private function menu(): array
    {
        // The application is kept between requests of a test; the menu is not
        request()->attributes->remove(MenuBuilder::class);
        $titles = function (array $items) use (&$titles): array {
            $found = [];
            foreach ($items as $item) {
                /** @var MenuItem $item */
                $item->hasChildren() ? $found[$item->title] = $titles($item->children) : $found[] = $item->title;
            }

            return $found;
        };

        $menu = [];
        foreach ($this->app->make(MenuBuilder::class)->tree() as $section) {
            $menu[$section->title] = $titles($section->children);
        }

        return $menu;
    }
}
