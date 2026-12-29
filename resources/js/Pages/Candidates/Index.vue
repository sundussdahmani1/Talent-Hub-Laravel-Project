<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import RecruiterLayout from '../../layouts/RecruiterLayout.vue';
import { useT } from '../../lib/i18n';
type Candidate = { id: number; name: string; email?: string; city?: string; years_experience?: number; skills?: string[]; applications_count: number };
const props = defineProps<{ candidates: { data: Candidate[]; links: Array<{ url: string | null; label: string; active: boolean }> }; filters: { q?: string; city?: string } }>();
const t = useT();
const q = ref(props.filters.q || '');
let timer: ReturnType<typeof setTimeout>;
watch(q, (value) => { clearTimeout(timer); timer = setTimeout(() => router.get('/candidats', { q: value || undefined }, { preserveState: true, replace: true }), 250); });
</script>
<template>
  <Head :title="t('Candidats')" /><RecruiterLayout active="candidates">
    <div class="page-head"><div><p class="eyebrow">TALENTHUB</p><h1>{{ t('Candidats') }}</h1><p class="muted">{{ t('Recherche plein texte dans votre vivier sécurisé.') }}</p></div></div>
    <section class="card"><label class="search-label" for="candidate-query">{{ t('Rechercher par nom, compétence ou expérience') }}</label><input id="candidate-query" v-model="q" class="search-input" type="search" :placeholder="t('Ex. développeur Vue, Casablanca…')" autocomplete="off" />
      <div class="table-wrap"><table><thead><tr><th>{{ t('Candidat') }}</th><th>{{ t('Ville') }}</th><th>{{ t('Expérience') }}</th><th>{{ t('Compétences') }}</th><th>{{ t('Candidatures') }}</th></tr></thead><tbody><tr v-for="candidate in candidates.data" :key="candidate.id"><td><Link :href="`/candidats/${candidate.id}`">{{ candidate.name }}</Link><small>{{ candidate.email }}</small></td><td>{{ candidate.city || '—' }}</td><td>{{ candidate.years_experience ?? '—' }}</td><td>{{ candidate.skills?.slice(0, 4).join(', ') || '—' }}</td><td>{{ candidate.applications_count }}</td></tr><tr v-if="!candidates.data.length"><td colspan="5" class="muted empty">{{ t('Aucun candidat trouvé.') }}</td></tr></tbody></table></div>
      <nav class="pagination" aria-label="Pages"><Link v-for="link in candidates.links" :key="link.label" :href="link.url || '#'" :class="{ current: link.active, disabled: !link.url }" v-html="link.label" /></nav>
    </section>
  </RecruiterLayout>
</template>
