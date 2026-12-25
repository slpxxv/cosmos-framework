import type { ComponentType, ReactNode } from 'react';

export interface BlockProps {
    children?: ReactNode;
    slot: (alias: string) => ReactNode;
}

// biome-ignore lint/suspicious/noExplicitAny: every component has its own props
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
        wrappers[id] = [...(wrappers[id] ?? []), wrapper];
    },
};

export type Registry = typeof registry;

export function register(components: Record<string, Loader>): void {
    Object.assign(loaders, components);
}

function notInBuild(key: string): Error {
    return new Error(`Component "${key}" is not in the build. Run: npm run build`);
}

export async function load(keys: string[]): Promise<void> {
    await Promise.all(
        keys.map(async (key) => {
            if (loaded[key]) return;
            const [id = key] = key.split('@');
            const component = replacements[id] ?? (await loaders[key]?.())?.default;
            if (!component) throw notInBuild(key);
            loaded[key] = (wrappers[id] ?? []).reduce((inner, wrap) => wrap(inner), component);
        }),
    );
}

export function component(key: string): BlockComponent {
    const found = loaded[key];
    if (!found) throw notInBuild(key);

    return found;
}
