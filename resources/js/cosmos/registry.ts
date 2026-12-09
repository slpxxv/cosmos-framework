import type { ComponentType, ReactNode } from 'react';

export interface BlockProps {
    children?: ReactNode;
    slot: (alias: string) => ReactNode;
}

export type BlockComponent = ComponentType<any>;
type Loader = () => Promise<{ default: BlockComponent }>;
type Wrapper = (Original: BlockComponent) => BlockComponent;

const loaders: Record<string, Loader> = {};
const replacements: Record<string, BlockComponent> = {};
const wrappers: Record<string, Wrapper[]> = {};
const loaded: Record<string, BlockComponent> = {};

export const registry = {
    replace(id: string, component: BlockComponent): void {
        replacements[id] = component;
    },
    wrap(id: string, wrapper: Wrapper): void {
        (wrappers[id] ??= []).push(wrapper);
    },
};

export type Registry = typeof registry;

export function register(components: Record<string, Loader>): void {
    Object.assign(loaders, components);
}

export async function load(keys: string[]): Promise<void> {
    await Promise.all(
        keys.map(async (key) => {
            if (loaded[key]) return;
            const id = key.split('@')[0];
            const loader = loaders[key];
            if (!replacements[id] && !loader) throw new Error(`Component "${key}" is not in the build. Run: npm run build`);
            const component = replacements[id] ?? (await loader()).default;
            loaded[key] = (wrappers[id] ?? []).reduce((inner, wrap) => wrap(inner), component);
        }),
    );
}

export function component(key: string): BlockComponent {
    return loaded[key];
}
