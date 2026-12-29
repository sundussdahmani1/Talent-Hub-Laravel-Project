<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import RecruiterLayout from '../../layouts/RecruiterLayout.vue';
import { useT } from '../../lib/i18n';
defineProps<{ status?: string | null; offers: { data: Array<{ id: number; title: string; location?: string; status: string; active_count: number; total_count: number; closes_at?: string }>; links: Array<{ url: string | null; label: string; active: boolean }> } }>();
const state: Record<string, string> = { published: 'Publiée', draft: 'Brouillon', closed: 'Clôturée', pending_approval: 'À valider', approved: 'Validée', archived: 'Archivée' };
const t = useT();
</script>
<template>
  <Head :title="t('Offres')" /><RecruiterLayout active="offers">
    <div class="page-head"><div><p class="eyebrow">{{ t('RECRUTEMENT') }}</p><h1>{{ t('Offres') }}</h1><p class="muted">{{ t('Pilotez vos postes et suivez les candidatures reçues.') }}</p></div><Link class="button" href="/offres/nouvelle">{{ t('Créer une offre') }}</Link></div>
    <section class="card table-wrap"><table><thead><tr><th>{{ t('Poste') }}</th><th>{{ t('Lieu') }}</th><th>{{ t('Statut') }}</th><th>{{ t('Candidatures') }}</th><th>{{ t('Clôture') }}</th><th></th></tr></thead><tbody><tr v-for="offer in offers.data" :key="offer.id"><td><Link :href="`/offres/${offer.id}`">{{ offer.title }}</Link></td><td>{{ offer.location || '-' }}</td><td><span class="badge">{{ t(state[offer.status] || offer.status) }}</span></td><td>{{ offer.active_count }} {{ t('actives') }} · {{ offer.total_count }} {{ t('total') }}</td><td>{{ offer.closes_at || '-' }}</td><td><Link :href="`/offres/${offer.id}/candidatures`">{{ t('Voir les candidatures') }}</Link></td></tr><tr v-if="!offers.data.length"><td colspan="6" class="muted empty">{{ t('Aucune offre à afficher.') }}</td></tr></tbody></table>
      <nav class="pagination" aria-label="Pages"><Link v-for="link in offers.links" :key="link.label" :href="link.url || '#'" :class="{ current: link.active, disabled: !link.url }" v-html="link.label" /></nav>
    </section>
  </RecruiterLayout>
</template>
