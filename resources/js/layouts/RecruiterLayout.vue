<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useT } from '../lib/i18n';
import { useUiStore } from '../stores/ui';
defineProps<{ active: string }>();
const t = useT();
const ui = useUiStore();
const page = usePage<{ auth?: { user?: { name: string; role?: string } }; company?: { name: string; type?: string }; csrf_token?: string }>();
const role = page.props.auth?.user?.role ?? '';
const isServiceAdmin = role === 'service_admin' && !page.props.company;
function switchLocale(locale: string) {
  const returnTo = window.location.pathname + window.location.search;
  window.location.assign(`/langue/${locale}?return=${encodeURIComponent(returnTo)}`);
}
const nav = computed(() => {
  if (isServiceAdmin) return [['admin', 'Entreprises clientes', '/console']];
  const items = [
    ['dashboard', t('Tableau de bord'), '/tableau-de-bord'],
    ['offers', t('Offres et candidatures'), '/offres'],
    ['interviews', t('Entretiens'), '/entretiens'],
    ['profile', t('Profil et agenda'), '/mon-profil'],
  ];
  if (page.props.company?.type === 'agency') items.push(['workspaces', t('Espaces clients'), '/espaces']);
  if (['company_admin', 'recruiter', 'agency', 'service_admin'].includes(role)) {
    items.push(['candidates', t('Candidats'), '/candidats'], ['lists', t('Viviers'), '/viviers'], ['tests', t('Tests en ligne'), '/tests'], ['scorecards', t('Grilles d’évaluation'), '/grilles'], ['templates', t('Modèles de messages'), '/modeles'], ['fairness', t('Équité'), '/equite']);
  }
  if (['company_admin', 'service_admin'].includes(role)) {
    items.push(['settings', t('Paramètres'), '/parametres'], ['team', t('Équipe'), '/equipe'], ['skills', t('Compétences'), '/competences'], ['billing', t('Facturation'), '/facturation'], ['audit', t('Journal d’audit'), '/journal']);
  }
  return items;
});
</script>

<template>
  <div class="shell">
    <aside class="sidebar">
      <Link href="/tableau-de-bord" class="brand"><img :src="'/img/logo-hd.png'" alt="TalentHub" /></Link>
      <p class="nav-caption">{{ t('ESPACE RECRUTEUR') }}</p>
      <button class="nav-toggle" type="button" :aria-expanded="ui.mobileNavigationOpen" @click="ui.toggleNavigation()">{{ ui.mobileNavigationOpen ? t('Fermer') : t('Menu') }}</button>
      <nav :class="{ 'nav-open': ui.mobileNavigationOpen }" :aria-label="t('Navigation principale')"><Link v-for="item in nav" :key="item[0]" :href="item[2]!" :class="{ active: active === item[0] }" @click="ui.closeNavigation()">{{ item[1] }}</Link></nav>
      <div class="side-foot">{{ page.props.company?.name ?? 'TalentHub' }}</div>
    </aside>
    <main class="main"><header class="topbar"><span>{{ page.props.auth?.user?.name ?? t('Espace recruteur') }}</span><nav class="locale-select" :aria-label="t('Langue')"><a v-for="locale in ['fr', 'en', 'ar']" :key="locale" :href="'/langue/' + locale" :aria-current="page.props.locale === locale ? 'page' : undefined" @click.prevent="switchLocale(locale)">{{ locale.toUpperCase() }}</a></nav><form method="post" action="/deconnexion"><input type="hidden" name="_token" :value="page.props.csrf_token as string" /><button class="text-button">{{ t('Déconnexion') }}</button></form></header><div class="content"><slot /></div></main>
  </div>
</template>
