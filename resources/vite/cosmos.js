import { execFileSync } from 'node:child_process';
import { realpathSync } from 'node:fs';

const ID = 'virtual:cosmos/components';

export default function cosmos({ php = process.env.PHP_BINARY || 'php' } = {}) {
    const manifest = JSON.parse(
        execFileSync(php, ['artisan', 'cosmos:frontend:manifest', '--no-ansi'], { encoding: 'utf8' }),
    );

    return {
        name: 'cosmos',
        config() {
            return {
                resolve: {
                    alias: { '@cosmos': manifest.core },
                    dedupe: ['react', 'react-dom', '@inertiajs/react', ...manifest.npm],
                },
                server: { fs: { allow: [process.cwd(), realpathSync(manifest.core)] } },
            };
        },
        resolveId(id) {
            return id === ID ? `\0${ID}` : null;
        },
        load(id) {
            if (id !== `\0${ID}`) return null;
            const imports = manifest.extensions.map((file, i) => `import extension${i} from ${JSON.stringify(file)};`);
            const components = Object.entries(manifest.components).map(
                ([key, file]) => `${JSON.stringify(key)}: () => import(${JSON.stringify(file)}),`,
            );

            return [
                ...imports,
                `export const components = {${components.join('\n')}};`,
                `export const extensions = [${manifest.extensions.map((_, i) => `extension${i}`).join(', ')}];`,
            ].join('\n');
        },
    };
}
