/** The module that resources/vite/cosmos.js generates. */
declare module 'virtual:cosmos/components' {
    import type { Registry } from '@cosmos/registry';
    import type { ComponentType } from 'react';

    // biome-ignore lint/suspicious/noExplicitAny: every component has its own props
    export const components: Record<string, () => Promise<{ default: ComponentType<any> }>>;
    export const extensions: ((registry: Registry) => void)[];
}
