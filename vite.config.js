import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';


export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/css/app1.css', 'resources/js/app.js'],
                refresh: true,
            }),
        ],
        server: {
            host: '0.0.0.0',
            port: Number(env.VITE_DEV_SERVER_PORT),
            strictPort: true,
            origin: env.VITE_DEV_SERVER_URL,
            hmr: {
                host: env.VITE_DEV_SERVER_HOST,
                protocol: 'ws',
                port: Number(env.VITE_DEV_SERVER_PORT),
            },
            cors: true,
        },
    };
});
