import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import 'preline/preline';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare global {
    interface Window {
        HSStaticMethods?: { autoInit: () => void };
    }
}

const appName = import.meta.env.VITE_APP_NAME || 'Licencias Centinela';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#60a5fa',
    },
});

// Preline busca sus componentes (menus desplegables, etc.) al cargar la pagina;
// con Inertia hay que volver a pedirselo tras cada navegacion.
router.on('navigate', () => {
    setTimeout(() => window.HSStaticMethods?.autoInit(), 50);
});
