import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { visualizer } from 'rollup-plugin-visualizer';
import { defineConfig } from 'vite';
import cosmos from './resources/vite/cosmos.js';

export default defineConfig({
    plugins: [
        cosmos(),
        laravel({ input: 'resources/js/app.tsx', ssr: 'resources/js/ssr.tsx', refresh: true }),
        react(),
        process.env.ANALYZE && visualizer({ filename: 'public/reports/bundle.html', gzipSize: true }),
    ],
});
