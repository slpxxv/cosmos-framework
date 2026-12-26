import { components, extensions } from 'virtual:cosmos/components';
import Page, { type PageProps } from './Page';
import { load, register, registry } from './registry';
import { componentKeys } from './tree';

register(components);
for (const extend of extensions) extend(registry);

export async function resolve(_name: string, page?: { props: unknown }) {
    await load(componentKeys((page?.props as PageProps | undefined)?.tree ?? null));

    return Page;
}
