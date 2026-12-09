import { createInertiaApp } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import ReactDOMServer from 'react-dom/server';
import { resolve } from './resolve';

export function serve(): void {
    createServer((page) =>
        createInertiaApp({
            page,
            render: ReactDOMServer.renderToString,
            resolve,
            setup: ({ App, props }) => <App {...props} />,
        }),
    );
}
