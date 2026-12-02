import { defineConfig } from 'vite';
import { readFileSync, readdirSync } from 'node:fs';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

const pdfPackage = new URL('.', import.meta.resolve('pdfjs-dist/package.json'));
const { version: pdfVersion } = JSON.parse(readFileSync(new URL('package.json', pdfPackage)));

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
        {
            name: 'pdf-reader-assets',
            apply: 'build',
            generateBundle() {
                for (const directory of ['cmaps', 'standard_fonts', 'iccs', 'wasm']) {
                    const source = new URL(`${directory}/`, pdfPackage);
                    for (const file of readdirSync(source)) {
                        this.emitFile({
                            type: 'asset',
                            fileName: `pdfjs/${pdfVersion}/${directory}/${file}`,
                            source: readFileSync(new URL(file, source)),
                        });
                    }
                }
            },
        },
    ],
    optimizeDeps: {
        // PDF.js ships browser-ready ES modules, including its separately loaded worker.
        exclude: ['pdfjs-dist'],
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
