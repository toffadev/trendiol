import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from 'ziggy-js';

createInertiaApp({
  resolve: (name) => resolvePageComponent(
    `./Client/Pages/${name}.vue`,
    import.meta.glob('./Client/Pages/**/*.vue')
  ),
  setup({ el, App, props, plugin }) {
    const app = createApp({ render: () => h(App, props) });
    app.use(plugin);
    app.use(ZiggyVue);
    return app.mount(el);
  },
  progress: {
    color: '#4B5563',
  },
});