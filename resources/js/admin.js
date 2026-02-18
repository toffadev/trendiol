import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { route } from 'ziggy-js';

// Initialiser Axios avec le token CSRF
/* const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
if (csrfToken) {
  window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
}

// Gestion automatique des erreurs CSRF 419
router.on('error', (event) => {
    if (event.detail.response.status === 419) {
        console.warn('Token CSRF expiré. Tentative de récupération d\'un nouveau token...');
        
        // Récupération automatique du nouveau token
        fetch(window.location.href, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newToken = doc.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            
            if (newToken) {
                // Mise à jour automatique du token
                document.querySelector('meta[name="csrf-token"]').setAttribute('content', newToken);
                window.axios.defaults.headers.common['X-CSRF-TOKEN'] = newToken;
                console.log('Token CSRF mis à jour avec succès');
            } else {
                console.warn('Impossible de récupérer le nouveau token, rechargement de la page...');
                window.location.reload();
            }
        })
        .catch(() => {
            console.error('Erreur lors de la récupération du token, rechargement de la page...');
            window.location.reload();
        });
    }
}); */

createInertiaApp({
  resolve: (name) => resolvePageComponent(`./Admin/Pages/${name}.vue`, import.meta.glob('./Admin/Pages/**/*.vue')),
  setup({ el, App, props, plugin }) {
    const app = createApp({ render: () => h(App, props) });
    app.config.globalProperties.$route = route;
    app.use(plugin);
    return app.mount(el);
  },
  progress: {
    color: '#4B5563',
  },
});