<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import RecruiterLayout from '../../layouts/RecruiterLayout.vue';
import { useT } from '../../lib/i18n';

type Criterion = { id?: number; label: string; kind: string; weight: number };
type Stage = { id?: number; name: string; kind: string; position: number; scorecard_id?: number | null; assessment_id?: number | null; auto_template_id?: number | null; auto_advance_score?: number | null; remove?: boolean };
const props = defineProps<{ isEdit: boolean; offer: Record<string, any>; criteria: Criterion[]; stages: Stage[]; scorecards: Array<{id:number;name:string}>; assessments: Array<{id:number;title:string}>; templates: Array<{id:number;name:string}>; contractTypes: string[]; cities: string[] }>();
const t = useT();
const rows = [...props.criteria.map((row) => ({...row})), ...Array.from({length: Math.max(0, 6 - props.criteria.length)}, () => ({label:'',kind:'weighted',weight:5}))];
const form = useForm({
  title: props.offer.title ?? '', description: props.offer.description ?? '', location: props.offer.location ?? '', remote: !!props.offer.remote,
  contract_type: props.offer.contract_type ?? props.contractTypes[0] ?? 'CDI', salary_min: props.offer.salary_min ?? '', salary_max: props.offer.salary_max ?? '',
  min_experience: props.offer.min_experience ?? '', skills: (props.offer.skills ?? []).join(', '), screening_questions: (props.offer.screening_questions ?? []).join('\n'),
  closes_at: String(props.offer.closes_at ?? '').slice(0, 10), budget_spent: props.offer.budget_spent ?? 0, criteria: rows,
});
const stageForm = useForm({stages: [...props.stages.map((stage) => ({...stage, position:Number(stage.position)})), ...Array.from({length:2}, (_, i) => ({name:'',kind:'interview',position:props.stages.length+i+1,scorecard_id:null,assessment_id:null,auto_template_id:null,auto_advance_score:null}))] as Stage[]});
function submit() { props.isEdit ? form.put(`/offres/${props.offer.id}`) : form.post('/offres'); }
function saveStages() { stageForm.put(`/offres/${props.offer.id}/etapes`); }
const kinds = ['screen','phone','test','interview','offer','hired'];
</script>

<template>
  <Head :title="isEdit ? t('Modifier l’offre') : t('Nouvelle offre')" />
  <RecruiterLayout active="offers">
    <div class="page-head"><div><p class="eyebrow">{{ t('RECRUTEMENT') }}</p><h1>{{ isEdit ? t('Modifier l’offre') : t('Nouvelle offre') }}</h1></div><Link class="button quiet" :href="isEdit ? `/offres/${offer.id}` : '/offres'">{{ t('Annuler') }}</Link></div>
    <form class="card form-grid" @submit.prevent="submit">
      <section>
        <div class="field"><label for="title">{{ t('Intitulé du poste') }}</label><input id="title" v-model="form.title" required maxlength="160"><small v-if="form.errors.title" class="error">{{ form.errors.title }}</small></div>
        <div class="field"><label for="description">{{ t('Description') }}</label><textarea id="description" v-model="form.description" rows="10" required maxlength="20000"/><small v-if="form.errors.description" class="error">{{ form.errors.description }}</small></div>
        <div class="grid3">
          <div class="field"><label for="contract_type">{{ t('Contrat') }}</label><select id="contract_type" v-model="form.contract_type"><option v-for="kind in contractTypes" :key="kind">{{ kind }}</option></select></div>
          <div class="field"><label for="location">{{ t('Ville') }}</label><input id="location" v-model="form.location" list="cities"><datalist id="cities"><option v-for="city in cities" :key="city" :value="city" /></datalist></div>
          <div class="field"><label for="min_experience">{{ t('Expérience minimale') }} ({{ t('ans') }})</label><input id="min_experience" v-model="form.min_experience" type="number" min="0" max="40"></div>
        </div>
        <div class="grid3">
          <div class="field"><label for="salary_min">{{ t('Salaire min.') }} (MAD/mois)</label><input id="salary_min" v-model="form.salary_min" type="number" min="0"></div>
          <div class="field"><label for="salary_max">{{ t('Salaire max.') }}</label><input id="salary_max" v-model="form.salary_max" type="number" min="0"><small v-if="form.errors.salary_max" class="error">{{ form.errors.salary_max }}</small></div>
          <div class="field"><label for="closes_at">{{ t('Date de clôture') }}</label><input id="closes_at" v-model="form.closes_at" type="date"><small v-if="form.errors.closes_at" class="error">{{ form.errors.closes_at }}</small></div>
        </div>
        <label class="check"><input v-model="form.remote" type="checkbox"> {{ t('Télétravail possible') }}</label>
        <div class="field"><label for="skills">{{ t('Compétences recherchées') }} - {{ t('séparées par des virgules') }}</label><input id="skills" v-model="form.skills"></div>
        <div class="field"><label for="screening_questions">{{ t('Questions de présélection') }} - {{ t('une par ligne') }}</label><textarea id="screening_questions" v-model="form.screening_questions" rows="3" /></div>
        <div class="field"><label for="budget_spent">{{ t('Budget de diffusion dépensé') }} (MAD)</label><input id="budget_spent" v-model="form.budget_spent" type="number" min="0"></div>
      </section>
      <aside>
        <h2>{{ t('Critères du moteur de correspondance') }}</h2><p class="muted small">{{ t('Un critère pondéré rapporte des points. Un critère éliminatoire signale la candidature au recruteur ; aucune candidature n’est écartée automatiquement.') }}</p>
        <div v-for="(criterion, index) in form.criteria" :key="index" class="row form-row">
          <input v-model="criterion.label" class="grow" :aria-label="`${t('Critère')} ${index + 1}`" :placeholder="t('Compétence ou exigence')">
          <select v-model="criterion.kind" :aria-label="t('Type')"><option value="weighted">{{ t('Pondéré') }}</option><option value="knockout">{{ t('Éliminatoire') }}</option></select>
          <input v-model="criterion.weight" type="number" min="1" max="10" :aria-label="t('Poids')">
        </div>
        <button class="button quiet small" type="button" @click="form.criteria.push({label:'',kind:'weighted',weight:5})">{{ t('Ajouter un critère') }}</button>
      </aside>
      <div class="form-actions"><button class="button" :disabled="form.processing">{{ t('Enregistrer') }}</button><Link class="button quiet" :href="isEdit ? `/offres/${offer.id}` : '/offres'">{{ t('Annuler') }}</Link></div>
    </form>

    <section v-if="isEdit" class="card section-card">
      <h2>{{ t('Étapes du pipeline de cette offre') }}</h2>
      <div class="table-wrap"><table><thead><tr><th>{{ t('Ordre') }}</th><th>{{ t('Nom') }}</th><th>{{ t('Type') }}</th><th>{{ t('Grille') }}</th><th>{{ t('Test') }}</th><th>{{ t('Message automatique') }}</th><th>{{ t('Passage auto dès le score') }}</th><th>{{ t('Retirer') }}</th></tr></thead><tbody>
        <tr v-for="(stage, index) in stageForm.stages" :key="stage.id ?? `new-${index}`"><td><input v-model="stage.position" type="number" min="1" max="99" :aria-label="t('Ordre')"></td><td><input v-model="stage.name" :placeholder="t('Nouvelle étape')" :aria-label="t('Nom')"></td><td><select v-model="stage.kind" :aria-label="t('Type')"><option v-for="kind in kinds" :key="kind" :value="kind">{{ t(kind) }}</option></select></td><td><select v-model="stage.scorecard_id"><option :value="null">-</option><option v-for="item in scorecards" :key="item.id" :value="item.id">{{ item.name }}</option></select></td><td><select v-model="stage.assessment_id"><option :value="null">-</option><option v-for="item in assessments" :key="item.id" :value="item.id">{{ item.title }}</option></select></td><td><select v-model="stage.auto_template_id"><option :value="null">-</option><option v-for="item in templates" :key="item.id" :value="item.id">{{ item.name }}</option></select></td><td><input v-model="stage.auto_advance_score" type="number" min="1" max="100"></td><td><input v-if="stage.id" v-model="stage.remove" type="checkbox" :aria-label="t('Retirer')"></td></tr>
      </tbody></table></div>
      <p class="muted small">{{ t('Les deux dernières lignes servent à ajouter des étapes. Une étape contenant des candidatures ne peut pas être retirée.') }}</p>
      <button class="button" :disabled="stageForm.processing" @click="saveStages">{{ t('Enregistrer les étapes') }}</button>
    </section>
  </RecruiterLayout>
</template>

<style scoped>
.form-grid{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(300px,1fr);gap:24px;padding:20px}.form-row{margin:0 0 7px}.form-row select{max-width:145px}.form-row input[type=number]{width:72px}.form-actions{grid-column:1/-1;display:flex;gap:8px}.section-card{margin-top:16px;padding:20px}.error{display:block;color:var(--bad)}.table-wrap{overflow:auto}@media(max-width:900px){.form-grid{grid-template-columns:1fr}}
</style>
