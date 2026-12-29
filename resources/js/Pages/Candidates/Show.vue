<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import RecruiterLayout from '../../layouts/RecruiterLayout.vue';
import { useT } from '../../lib/i18n';
type Candidate={id:number;name:string;email?:string|null;phone?:string|null;city?:string|null;years_experience?:number|null;expected_salary?:number|null;skills?:string[];tags?:string[];consent_at?:string|null;consent_purpose?:string|null;retention_until?:string|null;cv_status?:string};
const props=defineProps<{candidate:Candidate;cvText:string;applications:Array<Record<string,any>>;duplicates:Array<{id:number;name:string;email?:string|null;city?:string|null}>;merges:Array<{id:number;created_at:string}>;cvUrl?:string|null;clients:Array<{id:number;name:string}>}>();
const t=useT();
const form=useForm({city:props.candidate.city??'',years_experience:props.candidate.years_experience??'',skills:(props.candidate.skills??[]).join(', '),tags:(props.candidate.tags??[]).join(', ')});
const share=useForm({to_company_id:props.clients[0]?.id??''});
function save(){form.put(`/candidats/${props.candidate.id}`)}
function merge(id:number){useForm({keep_id:props.candidate.id,dup_id:id}).post('/fusions')}
function anonymize(){if(window.confirm(t('Supprimer définitivement les données personnelles de ce candidat ?')))useForm({}).post(`/candidats/${props.candidate.id}/anonymiser`)}
</script>
<template>
  <Head :title="candidate.name" /><RecruiterLayout active="candidates">
    <div class="page-head"><div><p class="eyebrow">{{ t('CANDIDATS') }}</p><h1>{{ candidate.name }}</h1><p class="muted">{{ [candidate.email,candidate.phone,candidate.city].filter(Boolean).join(' · ') }}</p></div><div class="row"><a class="button quiet" :href="`/candidats/${candidate.id}/export`">{{ t('Exporter ses données') }}</a><button class="button danger" @click="anonymize">{{ t('Supprimer ses données') }}</button></div></div>
    <div v-if="duplicates.length" class="card notice"><h2>{{ t('Doublons possibles') }}</h2><div v-for="duplicate in duplicates" :key="duplicate.id" class="row between duplicate"><span><Link :href="`/candidats/${duplicate.id}`">{{ duplicate.name }}</Link> · {{ duplicate.email }} · {{ duplicate.city }}</span><button class="button quiet small" @click="merge(duplicate.id)">{{ t('Fusionner dans ce profil') }}</button></div></div>
    <div v-for="item in merges" :key="item.id" class="card notice success row between"><span>{{ t('Un profil a été fusionné ici le') }} {{ new Date(item.created_at).toLocaleString() }}</span><button class="button quiet small" @click="useForm({}).post(`/fusions/${item.id}/annuler`)">{{ t('Annuler la fusion') }}</button></div>
    <div class="detail-grid">
      <section class="card section-card"><h2>{{ t('Candidatures') }}</h2><div class="table-wrap"><table><thead><tr><th>{{ t('Poste') }}</th><th>{{ t('Étape') }}</th><th>{{ t('Statut') }}</th><th>{{ t('Score') }}</th></tr></thead><tbody><tr v-for="application in applications" :key="application.id"><td><Link :href="`/candidatures/${application.id}`">{{ application.offer_title }}</Link><div class="muted small">{{ application.applied_at }}</div></td><td>{{ t(application.stage || '-') }}</td><td><span class="badge">{{ t(application.status) }}</span></td><td>{{ application.score === null ? '-' : Math.round(application.score) }}</td></tr><tr v-if="!applications.length"><td colspan="4" class="empty muted">{{ t('Aucune candidature.') }}</td></tr></tbody></table></div><details v-if="cvText" class="cv-text"><summary>{{ t('Texte extrait du CV') }}</summary><p class="prose">{{ cvText }}</p></details><a v-if="cvUrl" class="button quiet small" :href="cvUrl">{{ t('Télécharger le CV') }}</a></section>
      <aside class="card section-card"><h2>{{ t('Profil') }}</h2><form @submit.prevent="save"><div class="field"><label for="city">{{ t('Ville') }}</label><input id="city" v-model="form.city"></div><div class="field"><label for="years">{{ t('Années d’expérience') }}</label><input id="years" v-model="form.years_experience" type="number" min="0" max="60" step="0.5"></div><div class="field"><label for="skills">{{ t('Compétences') }}</label><input id="skills" v-model="form.skills"></div><div class="field"><label for="tags">{{ t('Étiquettes du vivier') }}</label><input id="tags" v-model="form.tags"></div><button class="button quiet" :disabled="form.processing">{{ t('Enregistrer') }}</button></form><p class="muted small consent">{{ t('Consentement') }} : {{ candidate.consent_at ? new Date(candidate.consent_at).toLocaleDateString() : '-' }}<br>{{ candidate.consent_purpose }}<br>{{ t('Conservé jusqu’au') }} {{ candidate.retention_until ? new Date(candidate.retention_until).toLocaleDateString() : '-' }}</p>
        <div v-if="clients.length" class="block"><h3>{{ t('Proposer à un client') }}</h3><form class="row" @submit.prevent="share.post(`/candidats/${candidate.id}/partager`)"><select v-model="share.to_company_id" :aria-label="t('Client')"><option v-for="client in clients" :key="client.id" :value="client.id">{{ client.name }}</option></select><button class="button quiet small">{{ t('Demander l’accord du candidat') }}</button></form><p class="muted small">{{ t('Rien n’est transmis tant que le candidat n’a pas accepté.') }}</p></div>
      </aside>
    </div>
  </RecruiterLayout>
</template>
<style scoped>
.detail-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(300px,1fr);gap:16px}.section-card{padding:20px}.notice{padding:16px;margin-bottom:12px}.duplicate{padding-top:8px}.success{background:#eff7f2}.table-wrap{overflow:auto}.cv-text{margin:16px 0}.consent{margin-top:18px}.block{margin-top:24px}@media(max-width:850px){.detail-grid{grid-template-columns:1fr}}
</style>
