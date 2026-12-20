import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(fileURLToPath(import.meta.url));

export default defineConfig({
    plugins: [vue()],
    base: '/sijilna-ui/build/',
    build: {
        outDir: path.resolve(root, '../../../public/sijilna-ui/build'),
        emptyOutDir: true,
        cssCodeSplit: false,
        manifest: true,
        rollupOptions: {
            input: path.resolve(root, 'resources/js/ui.js'),
            output: {
                entryFileNames: 'ui.js',
                chunkFileNames: 'chunks/[name]-[hash].js',
                assetFileNames: (assetInfo) => {
                    const name = assetInfo.name || '';

                    if (name.endsWith('.css')) {
                        return 'ui.css';
                    }

                    return 'assets/[name]-[hash][extname]';
                },
            },
        },
    },
});
