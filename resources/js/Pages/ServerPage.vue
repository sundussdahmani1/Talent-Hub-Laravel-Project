<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import RecruiterLayout from '../layouts/RecruiterLayout.vue';
import { computed } from 'vue';

const props = defineProps<{ title: string; content: string; active: string }>();
const active = computed(() => {
  if (props.active.startsWith('admin.')) return 'admin';
  if (props.active.startsWith('offers.') || props.active.startsWith('applications.')) return 'offers';
  if (props.active.startsWith('interviews.')) return 'interviews';
  if (props.active.startsWith('candidates.')) return 'candidates';
  if (props.active.startsWith('lists.')) return 'lists';
  if (props.active.startsWith('tests.')) return 'tests';
  if (props.active.startsWith('scorecards.')) return 'scorecards';
  if (props.active.startsWith('templates.')) return 'templates';
  if (props.active.startsWith('fairness.')) return 'fairness';
  if (props.active.startsWith('profile.') || props.active.startsWith('workspaces.')) return 'profile';
  if (props.active.startsWith('settings.') || props.active.startsWith('skills.') || props.active.startsWith('billing.') || props.active.startsWith('team.') || props.active.startsWith('audit.')) return 'settings';
  return 'dashboard';
});
</script>

<template>
  <Head :title="title" />
  <RecruiterLayout :active="active">
    <div class="legacy-content" v-html="content" />
  </RecruiterLayout>
</template>
