<?php

declare(strict_types=1);

namespace Cosmos\User\UI\Block;

use Cosmos\Framework\View\Element\Template;
use Cosmos\User\Application\Acl\AclNode;

final class AclTreeBlock extends Template
{
    /** @param array<string, AclNode>|null $nodes */
    public function renderNodes(?array $nodes = null): string
    {
        return $this->engine->render($this->files->template('Cosmos_User::role/tree-nodes'), [
            'block' => $this,
            'nodes' => $nodes ?? $this->pageData('acl'),
        ]);
    }

    public function isGranted(string $id): bool
    {
        $role = $this->pageData('role');

        return in_array($id, (array) old('resources', $role?->resources ?? []), true);
    }
}
