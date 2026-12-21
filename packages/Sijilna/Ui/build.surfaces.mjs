import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import tailwindcss from 'tailwindcss';
import autoprefixer from 'autoprefixer';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(fileURLToPath(import.meta.url));
const SURFACES = ['form', 'installer', 'marketing'];

// The non-Twenty surfaces (blueprint §D.13, §E): each compiles into its own
// small bundle beside the admin kit's ui.js/ui.css — tokens plus the field
// primitives, never the shell or the island registry.
export default defineConfig(({ mode }) => {
    if (! SURFACES.includes(mode)) {
        throw new Error(`build.surfaces.mjs expects --mode ${SURFACES.join('|')}`);
    }

    return {
        plugins: [vue()],
        base: '/sijilna-ui/build/',
        css: {
            postcss: {
                plugins: [
                    tailwindcss({ config: path.resolve(root, 'surfaces.tailwind.mjs') }),
                    autoprefixer(),
                ],
            },
        },
        build: {
            outDir: path.resolve(root, '../../../public/sijilna-ui/build'),
            emptyOutDir: false,
            cssCodeSplit: false,
            rollupOptions: {
                input: path.resolve(root, `resources/js/surfaces/${mode}.js`),
                output: {
                    entryFileNames: `${mode}.js`,
                    chunkFileNames: `chunks/${mode}-[name]-[hash].js`,
                    assetFileNames: (assetInfo) => {
                        const name = assetInfo.name || '';

                        if (name.endsWith('.css')) {
                            return `${mode}.css`;
                        }

                        return `assets/${mode}-[name]-[hash][extname]`;
                    },
                },
            },
        },
    };
});
