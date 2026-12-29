import { createInertiaApp, router } from '@inertiajs/vue3';
import { createApp, h } from 'vue';
import type { DefineComponent } from 'vue';
import { createPinia } from 'pinia';
import './styles/app.css';

const pages = import.meta.glob<{ default: DefineComponent }>('./Pages/**/*.vue');
const spaPath = /^\/(?:tableau-de-bord|offres|candidatures|candidats|entretiens|tests|modeles|grilles|viviers|equite|mon-profil|espaces|parametres|competences|facturation|equipe|journal|console)(?:\/|$)/;

createInertiaApp({
  resolve: async (name) => {
    const page = pages[`./Pages/${name}.vue`];
    if (!page) throw new Error(`Inertia page not found: ${name}`);
    return (await page()).default;
  },
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) }).use(plugin).use(createPinia()).mount(el);
  },
  progress: { color: '#b8862b' },
});

router.on('navigate', (event) => {
  const locale = String(event.detail.page.props.locale ?? 'fr');
  document.documentElement.lang = locale;
  document.documentElement.dir = locale === 'ar' ? 'rtl' : 'ltr';
});

// Keep existing Laravel forms and links inside the Inertia navigation cycle.
document.addEventListener('click', (event) => {
  if (!(event.target instanceof Element)) return;
  const anchor = event.target.closest<HTMLAnchorElement>('a[href]');
  if (!anchor || anchor.target || anchor.hasAttribute('download') || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  const url = new URL(anchor.href, window.location.href);
  if (url.origin !== window.location.origin || !spaPath.test(url.pathname) || url.hash && url.pathname === window.location.pathname) return;
  event.preventDefault();
  router.visit(url.href);
});

document.addEventListener('submit', (event) => {
  if (event.defaultPrevented) return;
  if (!(event.target instanceof HTMLFormElement)) return;
  const form = event.target;
  if (form.target || form.dataset.nativeSubmit === 'true') return;
  if (!spaPath.test(new URL(form.action, window.location.href).pathname)) return;
  event.preventDefault();
  const method = (form.method || 'GET').toLowerCase() as 'get' | 'post' | 'put' | 'patch' | 'delete';
  const submitter = (event as SubmitEvent).submitter;
  const data = submitter instanceof HTMLElement ? new FormData(form, submitter) : new FormData(form);
  router.visit(form.action, { method, data, preserveScroll: true });
});
