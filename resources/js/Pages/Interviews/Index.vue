<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import RecruiterLayout from '../../layouts/RecruiterLayout.vue';
import { useT } from '../../lib/i18n';
type Interview = {
  id: number; title: string; starts_at?: string; ends_at?: string; mode: string; video_link?: string;
  application: { id: number; candidate: { name: string }; offer: { title: string } };
  slots?: Array<{ id: number; starts_at: string }>;
};
defineProps<{ confirmed: Interview[]; proposed: Interview[] }>();
const t = useT();
const date = (value?: string) => value ? new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : '-';
</script>

<template>
  <Head :title="t('Entretiens')" /><RecruiterLayout active="interviews">
    <div class="page-head"><div><p class="eyebrow">{{ t('PLANIFICATION') }}</p><h1>{{ t('Entretiens') }}</h1><p class="muted">{{ t('Entretiens confirmés et créneaux en attente de réponse.') }}</p></div></div>
    <section class="card module-section"><div class="section-title"><h2>{{ t('Confirmés') }}</h2><span class="badge">{{ confirmed.length }}</span></div>
      <div class="table-wrap"><table><thead><tr><th>{{ t('Quand') }}</th><th>{{ t('Candidat') }}</th><th>{{ t('Offre') }}</th><th>{{ t('Format') }}</th><th></th></tr></thead><tbody><tr v-for="interview in confirmed" :key="interview.id"><td>{{ date(interview.starts_at) }}</td><td><Link :href="'/candidatures/' + interview.application.id">{{ interview.application.candidate.name }}</Link></td><td>{{ interview.application.offer.title }}</td><td>{{ interview.mode === 'video' ? t('Visioconférence') : t('Sur place') }}</td><td><a v-if="interview.video_link" :href="interview.video_link" target="_blank" rel="noopener">{{ t('Rejoindre') }}</a></td></tr><tr v-if="!confirmed.length"><td class="empty" colspan="5">{{ t('Aucun entretien confirmé.') }}</td></tr></tbody></table></div>
    </section>
    <section class="card module-section"><div class="section-title"><h2>{{ t('Créneaux proposés') }}</h2><span class="badge">{{ proposed.length }}</span></div>
      <div class="table-wrap"><table><thead><tr><th>{{ t('Candidat') }}</th><th>{{ t('Offre') }}</th><th>{{ t('Durée') }}</th><th>{{ t('Créneaux') }}</th><th></th></tr></thead><tbody><tr v-for="interview in proposed" :key="interview.id"><td><Link :href="'/candidatures/' + interview.application.id">{{ interview.application.candidate.name }}</Link></td><td>{{ interview.application.offer.title }}</td><td>{{ interview.slots?.length ? interview.slots.length + ' ' + t('proposés') : t('À renouveler') }}</td><td>{{ interview.slots?.slice(0, 2).map(slot => date(slot.starts_at)).join(' · ') || t('Aucun créneau') }}</td><td><Link :href="'/candidatures/' + interview.application.id">{{ t('Gérer') }}</Link></td></tr><tr v-if="!proposed.length"><td class="empty" colspan="5">{{ t('Aucun créneau en attente.') }}</td></tr></tbody></table></div>
    </section>
  </RecruiterLayout>
</template>
