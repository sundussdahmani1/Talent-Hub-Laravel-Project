<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import RecruiterLayout from '../../layouts/RecruiterLayout.vue';
import { useT } from '../../lib/i18n';
const props = defineProps<{offer:Record<string,any>;criteria:Array<{id:number;label:string;kind:string;weight:number}>;stages:Array<{id:number;name:string;count:number}>;companySlug:string;approvalMode:string;canPublish:boolean;isAdmin:boolean;sources:Record<string,string>}>();
const t=useT();
const statusLabels:Record<string,string>={published:'Publiée',draft:'Brouillon',closed:'Clôturée',pending_approval:'À valider',approved:'Validée',archived:'Archivée'};
function actions(){const status=props.offer.status;if(status==='draft')return props.approvalMode==='optional'&&props.canPublish?[['publish','Publier']]:[['request_approval','Demander la validation']];if(status==='pending_approval')return props.approvalMode==='budget'?(props.isAdmin?[['approve_budget','Valider le budget']]:[]):((props.approvalMode==='optional'&&props.canPublish)||props.isAdmin?[['approve','Valider et publier']]:[]);if(status==='approved')return props.canPublish?[['publish','Publier']]:[];if(status==='published')return [['close','Clôturer']];if(status==='closed')return props.canPublish?[['reopen','Republier'],['archive','Archiver']]:[];return []}
function changeStatus(action:string){useForm({action}).post(`/offres/${props.offer.id}/statut`)}
function duplicate(){useForm({}).post(`/offres/${props.offer.id}/dupliquer`)}
function track(source:string){return `${window.location.origin}/c/${props.companySlug}/offres/${props.offer.slug}?src=${source}`}
</script>
<template>
  <Head :title="offer.title" /><RecruiterLayout active="offers">
    <div class="page-head"><div><p class="eyebrow">{{ t('RECRUTEMENT') }} · {{ t(statusLabels[offer.status] || offer.status) }}</p><h1>{{ offer.title }}</h1><p class="muted">{{ offer.contract_type }}{{ offer.location ? ` · ${offer.location}` : '' }}{{ offer.remote ? ` · ${t('Télétravail possible')}` : '' }}</p></div><div class="row"><Link class="button" :href="`/offres/${offer.id}/candidatures`">{{ t('Voir les candidatures') }}</Link><Link class="button quiet" :href="`/offres/${offer.id}/modifier`">{{ t('Modifier') }}</Link></div></div>
    <div class="row actions"><button v-for="([action,label],i) in actions()" :key="action" class="button" :class="{'quiet':i>0}" @click="changeStatus(action)">{{ t(label) }}</button><button v-if="canPublish" class="button quiet" @click="duplicate">{{ t('Dupliquer') }}</button><a v-if="offer.status==='published'" class="button quiet" :href="`/c/${companySlug}/offres/${offer.slug}`" target="_blank" rel="noopener">{{ t('Voir sur le site carrière') }}</a></div>
    <div class="detail-grid">
      <section class="card section-card"><h2>{{ t('Description') }}</h2><p class="prose preserve">{{ offer.description }}</p><div v-if="offer.skills?.length" class="row tags"><span v-for="skill in offer.skills" :key="skill" class="tag">{{ skill }}</span></div><p v-if="offer.salary_min || offer.salary_max" class="muted">{{ t('Rémunération') }} : {{ offer.salary_min ?? '-' }} – {{ offer.salary_max ?? '-' }} MAD / {{ t('mois') }}</p><p v-if="offer.min_experience !== null">{{ t('Expérience minimale') }} : {{ offer.min_experience }} {{ t('ans') }}</p><p v-if="offer.closes_at" class="muted">{{ t('Clôture') }} : {{ String(offer.closes_at).slice(0,10) }}</p></section>
      <aside class="card section-card"><h2>{{ t('Où en sont les candidats') }}</h2><div v-for="stage in stages" :key="stage.id" class="stage-row"><span>{{ t(stage.name) }}</span><b>{{ stage.count }}</b></div><div class="block"><h2>{{ t('Critères de présélection') }}</h2><div v-if="criteria.length"><div v-for="criterion in criteria" :key="criterion.id" class="stage-row"><span>{{ criterion.label }}</span><span class="tag" :class="{bad:criterion.kind==='knockout'}">{{ criterion.kind==='knockout'?t('éliminatoire'):`${t('poids')} ${criterion.weight}` }}</span></div></div><p v-else class="muted small">{{ t('Aucun critère : le moteur utilise les compétences de l’offre.') }}</p></div>
        <div v-if="offer.status==='published'" class="block"><h2>{{ t('Liens de suivi par canal') }}</h2><p class="muted small">{{ t('Un lien par source rattache les candidatures reçues au bon canal.') }}</p><div v-for="(label,source) in sources" :key="source" class="field"><label :for="`track-${source}`">{{ t(label) }}</label><input :id="`track-${source}`" :value="track(source)" readonly @click="($event.target as HTMLInputElement).select()"></div></div>
      </aside>
    </div>
  </RecruiterLayout>
</template>
<style scoped>
.actions{margin:0 0 16px}.detail-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(300px,1fr);gap:16px}.section-card{padding:20px}.stage-row{display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px dotted var(--line)}.block{margin-top:20px}.preserve{white-space:pre-line}.tags{margin:14px 0}@media(max-width:850px){.detail-grid{grid-template-columns:1fr}}
</style>
