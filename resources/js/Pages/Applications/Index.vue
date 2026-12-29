<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import RecruiterLayout from '../../layouts/RecruiterLayout.vue';
import { useT } from '../../lib/i18n';

type Stage = { id: number; name: string };
type Application = { id: number; candidate: { id: number; name: string; city?: string; years_experience?: number; skills?: string[] }; stage_id: number | null; stage?: string; score: number | null; knockout_flagged: boolean; source: string; applied_at?: string };
const props = defineProps<{ offer: { id: number; title: string }; stages: Stage[]; applications: Application[]; filters: Record<string, string | undefined>; reasons: Record<string, string>; view: string; canMove: boolean }>();
const selected = ref<number[]>([]);
const action = ref<'move' | 'reject'>('move');
const stageId = ref('');
const reason = ref('');
const dragging = ref<number | null>(null);
const filters = ref({ ...props.filters });
const t = useT();
const lanes = computed(() => props.stages.map(stage => ({ ...stage, rows: props.applications.filter(app => app.stage_id === stage.id || (app.stage_id === null && stage.id === props.stages[0]?.id)) })));
function filter() { router.get('/offres/' + props.offer.id + '/candidatures', filters.value, { preserveState: true, replace: true }); }
function move(id: number, stage: number) { router.post('/candidatures/' + id + '/deplacer', { stage_id: stage }, { preserveScroll: true }); }
function bulkAction(event: Event) {
  event.preventDefault();
  if (!selected.value.length || (action.value === 'move' && !stageId.value) || (action.value === 'reject' && !reason.value)) return;
  router.post('/candidatures/actions', {
    ids: selected.value,
    action: action.value,
    stage_id: action.value === 'move' ? Number(stageId.value) : undefined,
    reason: action.value === 'reject' ? reason.value : undefined,
  }, { preserveScroll: true });
}
</script>

<template>
  <Head :title="t('Candidatures') + ' · ' + offer.title" />
  <RecruiterLayout active="offers">
    <div class="page-head"><div><p class="eyebrow">{{ t('PIPELINE') }}</p><h1>{{ offer.title }}</h1><p class="muted">{{ applications.length }} {{ t('candidatures affichées') }}</p></div><Link class="button secondary-button" :href="'/offres/' + offer.id">{{ t('Fiche de l’offre') }}</Link></div>
    <form class="app-filters card" @submit.prevent="filter">
      <label>{{ t('Recherche') }} <input v-model="filters.q" type="search" :placeholder="t('Nom, ville, compétence')" /></label>
      <label>{{ t('Score min.') }} <input v-model="filters.min_score" type="number" min="0" max="100" /></label>
      <label>{{ t('Statut') }} <select v-model="filters.status"><option value="active">{{ t('En cours') }}</option><option value="hired">{{ t('Embauchées') }}</option><option value="rejected">{{ t('Refusées') }}</option><option value="withdrawn">{{ t('Retirées') }}</option></select></label>
      <label>{{ t('Tri') }} <select v-model="filters.sort"><option value="score">{{ t('Meilleur score') }}</option><option value="date">{{ t('Plus récentes') }}</option><option value="name">{{ t('Nom') }}</option></select></label>
      <label class="filter-check"><input v-model="filters.flagged" type="checkbox" true-value="1" false-value="" /> {{ t('Critère éliminatoire') }}</label>
      <button class="button">{{ t('Filtrer') }}</button>
      <Link class="view-link" :href="'/offres/' + offer.id + '/candidatures?view=' + (view === 'kanban' ? 'list' : 'kanban')">{{ view === 'kanban' ? t('Afficher la liste') : t('Afficher le tableau') }}</Link>
    </form>
    <form v-if="canMove && selected.length" class="bulk-tools card" @submit.prevent="bulkAction">
      <strong>{{ selected.length }} {{ t('sélectionnée(s)') }}</strong>
      <label>{{ t('Action') }} <select v-model="action"><option value="move">{{ t('Déplacer') }}</option><option value="reject">{{ t('Refuser') }}</option></select></label>
      <label v-if="action === 'move'">{{ t('Déplacer vers') }} <select v-model="stageId" required><option value="">{{ t('Choisir une étape') }}</option><option v-for="stage in stages" :key="stage.id" :value="stage.id">{{ stage.name }}</option></select></label>
      <label v-else>{{ t('Motif de refus') }} <select v-model="reason" required><option value="">{{ t('Choisir un motif') }}</option><option v-for="(label, key) in reasons" :key="key" :value="key">{{ label }}</option></select></label>
      <button class="button">{{ action === 'move' ? t('Déplacer') : t('Refuser') }}</button><button type="button" class="text-button" @click="selected = []">{{ t('Effacer la sélection') }}</button>
    </form>
    <div v-if="view === 'list'" class="card table-wrap"><table><thead><tr><th v-if="canMove">{{ t('Choix') }}</th><th>{{ t('Candidat') }}</th><th>{{ t('Étape') }}</th><th>{{ t('Source') }}</th><th>{{ t('Reçue') }}</th><th>{{ t('Score') }}</th></tr></thead><tbody><tr v-for="app in applications" :key="app.id"><td v-if="canMove"><input v-model="selected" type="checkbox" :value="app.id" :aria-label="t('Sélectionner') + ' ' + app.candidate.name" /></td><td><Link :href="'/candidatures/' + app.id">{{ app.candidate.name }}</Link><small>{{ app.candidate.city || '—' }} <span v-if="app.knockout_flagged" class="warn">{{ t('Éliminatoire à vérifier') }}</span></small></td><td>{{ app.stage || '—' }}</td><td>{{ app.source }}</td><td>{{ app.applied_at || '—' }}</td><td>{{ app.score === null ? '—' : Math.round(app.score) }}</td></tr><tr v-if="!applications.length"><td colspan="6" class="empty">{{ t('Aucune candidature trouvée.') }}</td></tr></tbody></table></div>
    <div v-else class="pipeline" :class="{ 'read-only': !canMove }">
      <section v-for="lane in lanes" :key="lane.id" class="pipeline-lane" @dragover.prevent @drop="dragging && move(dragging, lane.id)">
        <header><h2>{{ lane.name }}</h2><span>{{ lane.rows.length }}</span></header>
        <article v-for="app in lane.rows" :key="app.id" class="pipeline-card" :class="{ flagged: app.knockout_flagged }" :draggable="canMove" @dragstart="dragging = app.id" @dragend="dragging = null">
          <div class="pipeline-card-head"><input v-if="canMove" v-model="selected" type="checkbox" :value="app.id" :aria-label="'Sélectionner ' + app.candidate.name" /><Link :href="'/candidatures/' + app.id">{{ app.candidate.name }}</Link></div>
          <p>{{ app.candidate.city || t('Ville non précisée') }}<span v-if="app.candidate.years_experience !== undefined"> · {{ app.candidate.years_experience }} {{ t('ans d’expérience') }}</span></p>
          <div class="pipeline-foot"><span v-if="app.knockout_flagged" class="warn">{{ t('À vérifier') }}</span><span class="score-chip">{{ app.score === null ? '—' : Math.round(app.score) + ' / 100' }}</span></div>
        </article>
        <p v-if="!lane.rows.length" class="empty-lane">{{ t('Aucune candidature') }}</p>
      </section>
    </div>
  </RecruiterLayout>
</template>
