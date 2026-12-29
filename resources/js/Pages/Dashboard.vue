<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import RecruiterLayout from '../layouts/RecruiterLayout.vue';
import { useT } from '../lib/i18n';

type Props = {
  data: {
    kpis: Record<string, number | null>;
    funnel: Array<{ label: string; count: number }>;
    load: Array<{ name: string; total: number }>;
  };
  usage: Record<string, { used: number; limit: number | null; pct: number | null }>;
};
defineProps<Props>();
const t = useT();
const labels: Record<string, string> = {
  open_offers: t('Offres publiées'), active_applications: t('Candidatures actives'),
  interviews_week: t('Entretiens cette semaine'), avg_days_to_hire: t('Délai moyen (jours)'),
  avg_response_hours: t('Réponse moyenne (heures)'), cost_per_hire: t('Coût par embauche'),
};
</script>

<template>
  <Head :title="t('Tableau de bord')" />
  <RecruiterLayout active="dashboard">
    <div class="page-head">
      <div><p class="eyebrow">{{ t('VOTRE ACTIVITÉ') }}</p><h1>{{ t('Tableau de bord') }}</h1><p class="muted">{{ t('Où en sont vos recrutements aujourd’hui.') }}</p></div>
      <Link class="button" href="/offres/nouvelle">{{ t('Nouvelle offre') }}</Link>
    </div>
    <section class="kpis" :aria-label="t('Indicateurs de recrutement')">
      <article v-for="(label, key) in labels" :key="key" class="card metric">
        <span class="muted">{{ label }}</span><strong>{{ data.kpis[key] ?? '-' }}</strong>
      </article>
    </section>
    <div class="columns">
      <section class="card">
        <h2>{{ t('Entonnoir de recrutement') }}</h2>
        <p class="muted">{{ t('Candidatures ayant atteint chaque étape') }}</p>
        <div v-for="row in data.funnel" :key="row.label" class="funnel-row">
          <span>{{ t(row.label) }}</span><div class="track"><i :style="{ width: `${Math.min(100, row.count / Math.max(1, data.funnel[0]?.count ?? 1) * 100)}%` }" /></div><b>{{ row.count }}</b>
        </div>
      </section>
      <section class="card">
        <h2>{{ t('Charge par recruteur') }}</h2>
        <p v-if="!data.load.length" class="muted">{{ t('Aucune candidature active.') }}</p>
        <div v-for="member in data.load" :key="member.name" class="load-row"><span>{{ member.name }}</span><b>{{ member.total }}</b></div>
      </section>
    </div>
    <section class="card plan">
      <h2>{{ t('Utilisation du plan') }}</h2>
      <div v-for="(item, key) in usage" :key="key" class="usage-row"><span>{{ t(key) }}</span><span>{{ item.used }} / {{ item.limit ?? t('illimité') }}</span></div>
    </section>
  </RecruiterLayout>
</template>
