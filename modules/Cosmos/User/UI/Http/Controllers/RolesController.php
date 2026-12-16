<?php

declare(strict_types=1);

namespace Cosmos\User\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use Cosmos\User\Application\Acl\AclTree;
use Cosmos\User\Application\Service\DeleteRole;
use Cosmos\User\Application\Service\SaveRole;
use Cosmos\User\Infrastructure\Persistence\RoleRecord;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class RolesController
{
    private const string MENU = 'Cosmos_User::roles_manage';

    public function __construct(private Messages $messages) {}

    public function index(): Page
    {
        return AdminPage::make('admin_roles_index', __('Roles'), self::MENU);
    }

    public function create(AclTree $acl): Page
    {
        return $this->form(null, $acl);
    }

    public function edit(RoleRecord $role, AclTree $acl): Page
    {
        return $this->form($role, $acl);
    }

    public function store(Request $request, SaveRole $save): RedirectResponse
    {
        return $this->save($request, $save, null);
    }

    public function update(Request $request, SaveRole $save, RoleRecord $role): RedirectResponse
    {
        return $this->save($request, $save, $role);
    }

    public function destroy(Request $request, RoleRecord $role, DeleteRole $delete): RedirectResponse
    {
        try {
            $delete->handle($role->id, (int) $request->user('admin')->getAuthIdentifier());
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back();
        }
        $this->messages->success(__('Role :name was deleted.', ['name' => $role->name]));

        return redirect()->route('admin.roles.index');
    }

    private function form(?RoleRecord $role, AclTree $acl): Page
    {
        return AdminPage::make('admin_roles_edit', $role ? $role->name : __('New role'), self::MENU)
            ->with(['role' => $role, 'acl' => $acl->roots()])
            ->tap(function (Layout $layout) use ($role): void {
                $role === null
                    ? $layout->structure()->remove('role.delete')
                    : $layout->getBlock('role.delete')?->setData('url', route('admin.roles.destroy', $role));
            });
    }

    private function save(Request $request, SaveRole $save, ?RoleRecord $role): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'access' => ['required', 'in:all,custom'],
            'resources' => ['array'],
            'resources.*' => ['string'],
            'current_password' => ['required', 'current_password:admin'],
        ], [], ['current_password' => __('your password')]);

        try {
            $saved = $save->handle($role?->id, $data['name'], $data['access'] === 'all', $data['resources'] ?? [], (int) $request->user('admin')->getAuthIdentifier());
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back()->withInput($request->except('current_password'));
        }

        $this->messages->success(__('Role :name was saved.', ['name' => $saved->name()]));

        return redirect()->route('admin.roles.edit', $saved->id);
    }
}
