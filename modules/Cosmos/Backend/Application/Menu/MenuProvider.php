<?php

declare(strict_types=1);

namespace Cosmos\Backend\Application\Menu;

/** Menu items known only at run time; name the class as "provider" of an item in etc/menu.php. */
interface MenuProvider
{
    /**
     * Declarations as in etc/menu.php, without "parent" and "sort", which come from the item that
     * named the provider. They are shown in the order returned.
     *
     * @return array<string, array<string, mixed>>
     */
    public function items(): array;
}
