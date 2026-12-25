<?php

declare(strict_types=1);

namespace Cosmos\User\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\Infrastructure\Http\AuthenticateAdmin;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Config\Application\Source\Locales;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\DeleteAdminUser;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Cosmos\User\Infrastructure\Persistence\RoleRecord;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final readonly class UsersController
{
    private const string MENU = 'Cosmos_User::users_manage';

    public function __construct(private Messages $messages) {}

    public function index(): Page
    {
        return AdminPage::make('admin_users_index', __('Users'), self::MENU);
    }

    public function create(): Page
    {
        return $this->form(null);
    }

    public function edit(AdminUserRecord $user): Page
    {
        return $this->form($user);
    }

    public function store(Request $request, SaveAdminUser $save): RedirectResponse
    {
        return $this->save($request, $save, null);
    }

    public function update(Request $request, SaveAdminUser $save, AdminUserRecord $user): RedirectResponse
    {
        return $this->save($request, $save, $user);
    }

    public function destroy(Request $request, AdminUserRecord $user, DeleteAdminUser $delete): RedirectResponse
    {
        try {
            $delete->handle($user->id, (int) $request->user('admin')->getAuthIdentifier());
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back();
        }

        $this->messages->success(__('User :name was deleted.', ['name' => $user->name]));

        return redirect()->route('admin.users.index');
    }

    private function form(?AdminUserRecord $user): Page
    {
        $passwordRule = Password::defaults();

        return AdminPage::make('admin_users_edit', $user ? $user->name : __('New user'), self::MENU)
            ->with([
                'user' => $user,
                'roles' => RoleRecord::query()->orderBy('name')->pluck('name', 'id')->all(),
                'locales' => app(Locales::class)->toOptions(),
                'passwordMin' => $passwordRule instanceof Password ? $passwordRule->appliedRules()['min'] : 8,
            ])
            ->tap(function (Layout $layout) use ($user): void {
                $user === null
                    ? $layout->structure()->remove('user.delete')
                    : $layout->getBlock('user.delete')?->setData('url', route('admin.users.destroy', $user));
            });
    }

    private function save(Request $request, SaveAdminUser $save, ?AdminUserRecord $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'role_id' => ['required', 'integer', Rule::exists('admin_roles', 'id')],
            'is_active' => ['boolean'],
            'locale' => ['nullable', Rule::in(array_keys(app(Locales::class)->toOptions()))],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults(), 'confirmed'],
            'current_password' => ['required', 'current_password:admin'],
        ], [], ['current_password' => __('your password')]);

        try {
            $saved = $save->handle(new AdminUserData(
                id: $user?->id,
                name: $data['name'],
                email: $data['email'],
                roleId: (int) $data['role_id'],
                active: (bool) ($data['is_active'] ?? false),
                password: $data['password'] ?? null,
                locale: $data['locale'] ?? null,
            ), (int) $request->user('admin')->getAuthIdentifier());
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back()->withInput($request->except('password', 'password_confirmation', 'current_password'));
        }

        if ($saved->id === (int) $request->user('admin')->getAuthIdentifier()) {
            $request->session()->put(
                AuthenticateAdmin::PASSWORD_HASH,
                AdminUserRecord::query()->findOrFail($saved->id)->password,
            );
        }

        $this->messages->success(__('User :name was saved.', ['name' => $saved->name()]));

        return redirect()->route('admin.users.edit', $saved->id);
    }
}
