import { defineConfig, type Plugin } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import path from 'node:path';

function devServerRedirect(): Plugin {
    return {
        name: 'dev-server-redirect',
        configureServer(server) {
            server.middlewares.use((req, res, next) => {
                const accept = req.headers.accept || '';
                const url = req.url || '';
                const isHtml = accept.includes('text/html') || url === '/' || url === '/index.html';
                const isAsset =
                    url.startsWith('/@') ||
                    url.startsWith('/resources') ||
                    url.startsWith('/node_modules') ||
                    url.startsWith('/src') ||
                    url.startsWith('/public') ||
                    url.startsWith('/assets') ||
                    url.startsWith('/manifest.webmanifest') ||
                    url.startsWith('/favicon.ico') ||
                    url.includes('.');

                if (req.method === 'GET' && isHtml && !isAsset) {
                    const targetPath = (url === '/index.html' || url === '') ? '/' : url;
                    res.writeHead(302, {
                        Location: `http://localhost:8000${targetPath}`,
                        'Cache-Control': 'no-cache',
                    });
                    res.end();
                    return;
                }
                next();
            });
        },
    };
}

export default defineConfig(({ command }) => ({
    publicDir: command === 'serve' ? 'public' : false,
    plugins: [
        devServerRedirect(),
        laravel({
            input: ['resources/js/app.ts'],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        alias: {
            '@': path.resolve(import.meta.dirname, './resources/js'),
        },
    },
    server: {
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        cors: true,
        hmr: {
            host: 'localhost',
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
}));
