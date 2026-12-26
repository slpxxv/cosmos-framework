import { router } from '@inertiajs/react';
import { useSyncExternalStore } from 'react';

let raw = '';
let data: Record<string, string> = {};

function read(): Record<string, string> {
    const value = document.cookie.match(/(?:^|; )cosmos_private=([^;]*)/)?.[1] ?? '';
    if (value !== raw) {
        raw = value;
        try {
            data = value ? JSON.parse(decodeURIComponent(value)) : {};
        } catch {
            data = {};
        }
    }

    return data;
}

const subscribe = (changed: () => void) => router.on('navigate', changed);

export function usePrivate(key: string): string | undefined {
    return useSyncExternalStore(
        subscribe,
        () => read()[key],
        () => undefined,
    );
}

export function Private({ name, fallback = '' }: { name: string; fallback?: string }) {
    const value = usePrivate(name);

    return (
        <span data-private={name} suppressHydrationWarning>
            {value ?? fallback}
        </span>
    );
}
