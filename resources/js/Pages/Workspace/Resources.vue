<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import RecruiterLayout from '../../layouts/RecruiterLayout.vue';
import { useT } from '../../lib/i18n';

type Candidate = { id: number; name: string; email: string | null; city: string | null };
type TalentList = { id: number; name: string; candidates_count: number; last_nurtured_at: string | null; candidates: Candidate[] };
type MessageTemplate = { id: number; name: string; kind: string; subject: string; body: string };
type Scorecard = { id: number; name: string; criteria: Array<{ label: string; weight: number }> };
type Skill = { id: number; name: string; category: string | null; synonyms: string[] };
type Member = { id: number; name: string; email: string; role: string };
type AuditLog = { id: number; created_at: string | null; user: string | null; action: string; resource_type: string | null; resource_id: number | null; ip: string | null };
type Props = {
  type: 'lists' | 'templates' | 'scorecards' | 'skills' | 'team' | 'audit' | 'fairness' | 'workspaces';
  lists?: TalentList[];
  templates?: MessageTemplate[];
  scorecards?: Scorecard[];
  own?: Skill[];
  common?: Skill[];
  members?: Member[];
  usage?: { users?: { used: number; limit: number | null } };
  logs?: { data: AuditLog[]; links: Array<{ url: string | null; label: string; active: boolean }> };
  filter?: string;
  rows?: Array<{ label: string; n: number; visible: boolean; avg: number; top_third: number }>;
  min?: number;
  total?: number;
  clients?: Array<{ id: number; name: string; slug: string }>;
  agency?: { name: string };
};

const props = defineProps<Props>();
const t = useT();
const page = usePage<{ csrf_token: string; locale?: string; flash?: { ok?: string | null; error?: string | null }; auth?: { user?: { id: number } } }>();
const csrf = page.props.csrf_token;
const locale = page.props.locale ?? 'fr';
const messageVariables = '{{candidat}} {{entreprise}}';
const templateVariables = ['{{candidat}}', '{{offre}}', '{{entreprise}}', '{{lien_suivi}}', '{{etape}}'];
const kinds = [
  ['custom', 'Libre'], ['invite', 'Accusé de réception'], ['rejection', 'Réponse négative'],
  ['test', 'Invitation à un test'], ['interview', 'Proposition d’entretien'], ['reminder', 'Rappel d’entretien'],
  ['offer', 'Offre envoyée'], ['offer_letter', 'Lettre d’offre'],
];
const roles = [
  ['company_admin', 'Administrateur'], ['recruiter', 'Recruteur'], ['manager', 'Responsable de recrutement'], ['agency', 'Cabinet de recrutement'],
];
const formatDate = (value: string | null) => value ? new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : '-';
const roleName = (value: string) => roles.find(([key]) => key === value)?.[1] ?? value;
const kindName = (value: string) => kinds.find(([key]) => key === value)?.[1] ?? value;
const stageFilter = (value: string) => router.get('/journal', value ? { action: value } : {}, { preserveState: true, replace: true });
</script>

<template>
  <Head :title="t(type === 'lists' ? 'Viviers de talents' : type === 'templates' ? 'Modèles de messages' : type === 'scorecards' ? 'Grilles d’évaluation' : type === 'skills' ? 'Référentiel de compétences' : type === 'team' ? 'Équipe' : type === 'audit' ? 'Journal d’audit' : type === 'fairness' ? 'Équité du classement' : 'Espaces clients')" />
  <RecruiterLayout :active="type === 'lists' ? 'lists' : type === 'templates' ? 'templates' : type === 'scorecards' ? 'scorecards' : type === 'skills' ? 'skills' : type === 'team' ? 'team' : type === 'audit' ? 'audit' : type === 'fairness' ? 'fairness' : 'workspaces'">
    <div v-if="page.props.flash?.ok" class="flash ok" role="status">{{ page.props.flash.ok }}</div>
    <div v-if="page.props.flash?.error" class="flash error" role="alert">{{ page.props.flash.error }}</div>

    <template v-if="type === 'lists'">
      <div class="page-head"><div><h1>{{ t('Viviers de talents') }}</h1><p>{{ t('Des listes de candidats à garder au chaud pour de futures offres, avec relance groupée.') }}</p></div></div>
      <details v-for="(list, index) in lists" :key="list.id" class="panel resource-panel" :open="index === 0">
        <summary><b>{{ list.name }}</b> <span class="muted">({{ list.candidates_count }})</span><span v-if="list.last_nurtured_at" class="muted small"> · {{ t('Dernière relance') }} {{ formatDate(list.last_nurtured_at) }}</span></summary>
        <div class="table-wrap"><table class="ledger"><tbody>
          <tr v-for="candidate in list.candidates" :key="candidate.id"><td><Link :href="`/candidats/${candidate.id}`">{{ candidate.name }}</Link><div class="muted small">{{ candidate.email }} {{ candidate.city }}</div></td><td class="right"><form method="post" :action="`/viviers/${list.id}/candidats/${candidate.id}`"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="_method" value="DELETE"><button class="btn quiet small">{{ t('Retirer') }}</button></form></td></tr>
          <tr v-if="!list.candidates.length"><td class="muted">{{ t('Ce vivier est vide. Ajoutez des candidats depuis la base de candidats.') }}</td></tr>
        </tbody></table></div>
        <form v-if="list.candidates_count" method="post" :action="`/viviers/${list.id}/relance`" class="block">
          <input type="hidden" name="_token" :value="csrf"><h2>{{ t('Relancer ce vivier') }}</h2>
          <div class="field"><label>{{ t('Objet') }}</label><input name="subject" required></div>
          <div class="field"><label>{{ t('Message') }} <span class="hint">{{ messageVariables }}</span></label><textarea name="body" rows="5" required></textarea></div>
          <button class="btn">{{ t('Envoyer la relance') }}</button>
        </form>
        <form method="post" :action="`/viviers/${list.id}`" class="inline"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="_method" value="DELETE"><button class="btn quiet small">{{ t('Supprimer le vivier') }}</button></form>
      </details>
      <p v-if="!lists?.length" class="muted">{{ t('Aucun vivier pour le moment.') }}</p>
      <form method="post" action="/viviers" class="block row resource-create"><input type="hidden" name="_token" :value="csrf"><div class="field"><label for="new-list-name">{{ t('Nouveau vivier') }}</label><input id="new-list-name" name="name" required></div><button class="btn">{{ t('Créer') }}</button></form>
    </template>

    <template v-else-if="type === 'templates'">
      <div class="page-head"><div><h1>{{ t('Modèles de messages') }}</h1><p>{{ t('Variables disponibles :') }} <code v-for="variable in templateVariables" :key="variable">{{ variable }}</code></p></div></div>
      <details v-for="template in templates" :key="template.id" class="panel resource-panel"><summary>{{ template.name }} <span class="tag">{{ t(kindName(template.kind)) }}</span></summary>
        <form method="post" :action="`/modeles/${template.id}`"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="_method" value="PUT"><div class="field"><label>{{ t('Nom') }}</label><input name="name" :value="template.name" required></div><div class="field"><label>{{ t('Type') }}</label><select name="kind"><option v-for="[key, label] in kinds" :key="key" :value="key" :selected="key === template.kind">{{ t(label) }}</option></select></div><div class="field"><label>{{ t('Objet') }}</label><input name="subject" :value="template.subject" required></div><div class="field"><label>{{ t('Message') }}</label><textarea name="body" rows="5" :value="template.body" required></textarea></div><button class="btn small">{{ t('Enregistrer') }}</button></form>
        <form method="post" :action="`/modeles/${template.id}`" class="inline"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="_method" value="DELETE"><button class="btn quiet small">{{ t('Supprimer') }}</button></form>
      </details>
      <form method="post" action="/modeles" class="block"><input type="hidden" name="_token" :value="csrf"><h2>{{ t('Nouveau modèle') }}</h2><div class="field"><label>{{ t('Nom') }}</label><input name="name" required></div><div class="field"><label>{{ t('Type') }}</label><select name="kind"><option v-for="[key, label] in kinds" :key="key" :value="key">{{ t(label) }}</option></select></div><div class="field"><label>{{ t('Objet') }}</label><input name="subject" required></div><div class="field"><label>{{ t('Message') }}</label><textarea name="body" rows="5" required></textarea></div><button class="btn">{{ t('Ajouter') }}</button></form>
    </template>

    <template v-else-if="type === 'scorecards'">
      <div class="page-head"><div><h1>{{ t('Grilles d’évaluation') }}</h1><p>{{ t('Une ligne par critère, au format « Libellé | poids » (poids de 1 à 5).') }}</p></div></div>
      <details v-for="card in scorecards" :key="card.id" class="panel resource-panel"><summary>{{ card.name }}</summary><form method="post" :action="`/grilles/${card.id}`"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="_method" value="PUT"><div class="field"><label>{{ t('Nom') }}</label><input name="name" :value="card.name" required></div><div class="field"><label>{{ t('Critères') }}</label><textarea name="criteria" rows="5" :value="card.criteria.map((item) => `${item.label} | ${item.weight}`).join('\n')"></textarea></div><button class="btn small">{{ t('Enregistrer') }}</button></form><form method="post" :action="`/grilles/${card.id}`" class="inline"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="_method" value="DELETE"><button class="btn quiet small">{{ t('Supprimer') }}</button></form></details>
      <form method="post" action="/grilles" class="block"><input type="hidden" name="_token" :value="csrf"><h2>{{ t('Nouvelle grille') }}</h2><div class="field"><label>{{ t('Nom') }}</label><input name="name" required></div><div class="field"><label>{{ t('Critères') }}</label><textarea name="criteria" rows="5" placeholder="Compétences techniques | 3&#10;Communication | 2"></textarea></div><button class="btn">{{ t('Ajouter') }}</button></form>
    </template>

    <template v-else-if="type === 'skills'">
      <div class="page-head"><div><h1>{{ t('Référentiel de compétences') }}</h1><p>{{ t('Les synonymes ramènent plusieurs formes à une compétence normalisée. Ajoutez les compétences propres à votre métier.') }}</p></div></div>
      <h2>{{ t('Vos compétences') }}</h2>
      <details v-for="skill in own" :key="skill.id" class="panel resource-panel"><summary><b>{{ skill.name }}</b> <span class="muted small">{{ skill.synonyms.join(', ') }}</span></summary><form method="post" :action="`/competences/${skill.id}`"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="_method" value="PUT"><div class="field"><label>{{ t('Nom') }}</label><input name="name" :value="skill.name" required></div><div class="field"><label>{{ t('Catégorie') }}</label><input name="category" :value="skill.category ?? ''"></div><div class="field"><label>{{ t('Synonymes') }}</label><input name="synonyms" :value="skill.synonyms.join(', ')"></div><button class="btn small">{{ t('Enregistrer') }}</button></form><form method="post" :action="`/competences/${skill.id}`" class="inline"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="_method" value="DELETE"><button class="btn quiet small">{{ t('Supprimer') }}</button></form></details>
      <form method="post" action="/competences" class="block"><input type="hidden" name="_token" :value="csrf"><h2>{{ t('Nouvelle compétence') }}</h2><div class="field"><label>{{ t('Nom') }}</label><input name="name" required></div><div class="field"><label>{{ t('Catégorie') }}</label><input name="category"></div><div class="field"><label>{{ t('Synonymes') }}</label><input name="synonyms"></div><button class="btn">{{ t('Ajouter') }}</button></form>
      <section class="block"><h2>{{ t('Socle commun') }}</h2><p class="muted small">{{ t('Fourni par TalentHub, en lecture seule.') }}</p><div class="table-wrap"><table class="ledger"><tbody><tr v-for="skill in common" :key="skill.id"><td><b>{{ skill.name }}</b></td><td class="muted">{{ skill.category }}</td><td class="muted small">{{ skill.synonyms.join(', ') }}</td></tr></tbody></table></div></section>
    </template>

    <template v-else-if="type === 'team'">
      <div class="page-head"><div><h1>{{ t('Équipe') }}</h1><p>{{ usage?.users?.used }}{{ usage?.users?.limit ? ` / ${usage.users.limit}` : '' }} {{ t('utilisateurs') }}</p></div></div>
      <div class="table-wrap"><table class="ledger"><thead><tr><th>{{ t('Nom') }}</th><th>{{ t('Rôle') }}</th><th></th></tr></thead><tbody><tr v-for="member in members" :key="member.id"><td><b>{{ member.name }}</b><div class="muted small">{{ member.email }}</div></td><td><span v-if="member.id === page.props.auth?.user?.id">{{ t(roleName(member.role)) }}</span><form v-else method="post" :action="`/equipe/${member.id}`" class="row"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="_method" value="PUT"><select name="role" :aria-label="t('Rôle')"><option v-for="[key, label] in roles" :key="key" :value="key" :selected="key === member.role">{{ t(label) }}</option></select><button class="btn ghost small">{{ t('Changer') }}</button></form></td><td class="right"><form v-if="member.id !== page.props.auth?.user?.id" method="post" :action="`/equipe/${member.id}`"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="_method" value="DELETE"><button class="btn quiet small">{{ t('Supprimer') }}</button></form></td></tr></tbody></table></div>
      <form method="post" action="/equipe" class="block grid3 resource-team-form"><input type="hidden" name="_token" :value="csrf"><h2>{{ t('Ajouter un collègue') }}</h2><div class="field"><label>{{ t('Nom') }}</label><input name="name" required></div><div class="field"><label>{{ t('Adresse e-mail') }}</label><input type="email" name="email" required></div><div class="field"><label>{{ t('Rôle') }}</label><select name="role"><option v-for="[key, label] in roles" :key="key" :value="key">{{ t(label) }}</option></select></div><button class="btn">{{ t('Créer le compte') }}</button><p class="muted small">{{ t('Un mot de passe provisoire est généré pour la personne.') }}</p></form>
    </template>

    <template v-else-if="type === 'audit'">
      <div class="page-head"><div><h1>{{ t('Journal d’audit') }}</h1><p>{{ t('Consultations de profils, exports, téléchargements et changements de décision.') }}</p></div></div>
      <div class="toolbar"><div class="field"><label for="audit-action">{{ t('Type d’action') }}</label><select id="audit-action" :value="filter ?? ''" @change="stageFilter(($event.target as HTMLSelectElement).value)"><option value="">{{ t('Toutes') }}</option><option value="candidate.">{{ t('Candidats') }}</option><option value="application.">{{ t('Candidatures') }}</option><option value="decision.">{{ t('Décisions') }}</option><option value="file.">{{ t('Fichiers') }}</option><option value="user.">{{ t('Équipe') }}</option><option value="settings.">{{ t('Paramètres') }}</option></select></div></div>
      <div class="table-wrap"><table class="ledger"><thead><tr><th>{{ t('Date') }}</th><th>{{ t('Qui') }}</th><th>{{ t('Action') }}</th><th>{{ t('Objet') }}</th><th>{{ t('Adresse IP') }}</th></tr></thead><tbody><tr v-for="log in logs?.data" :key="log.id"><td>{{ formatDate(log.created_at) }}</td><td>{{ log.user ?? '-' }}</td><td><code>{{ log.action }}</code></td><td>{{ log.resource_type }}{{ log.resource_id ? ` #${log.resource_id}` : '' }}</td><td class="muted">{{ log.ip }}</td></tr><tr v-if="!logs?.data.length"><td colspan="5" class="muted">{{ t('Aucun résultat.') }}</td></tr></tbody></table></div>
      <nav class="pagination" :aria-label="t('Pages')"><Link v-for="item in logs?.links" :key="item.label" :href="item.url ?? '#'"><span v-html="item.label" /></Link></nav>
    </template>

    <template v-else-if="type === 'fairness'">
      <div class="page-head"><div><h1>{{ t('Équité du classement') }}</h1><p class="prose">{{ t('Le score ne tient jamais compte d’informations sensibles. Ce rapport compare les résultats agrégés entre groupes déclaratifs facultatifs afin de repérer un effet indirect.') }}</p></div></div>
      <p class="muted small">{{ total }} {{ t('candidatures analysées') }}</p>
      <div class="table-wrap"><table class="ledger"><thead><tr><th>{{ t('Groupe déclaré') }}</th><th class="right">{{ t('Candidatures') }}</th><th class="right">{{ t('Score moyen') }}</th><th class="right">{{ t('Dans le premier tiers') }}</th></tr></thead><tbody><tr v-for="row in rows" :key="row.label"><td>{{ row.label }}</td><td class="right">{{ row.n }}</td><template v-if="row.visible"><td class="right">{{ row.avg }}</td><td class="right">{{ row.top_third }} %</td></template><td v-else colspan="2" class="right muted">{{ t('Moins de :n candidatures, non affiché', { n: min ?? 5 }) }}</td></tr><tr v-if="!rows?.length"><td colspan="4" class="muted">{{ t('Aucun groupe déclaratif renseigné pour le moment.') }}</td></tr></tbody></table></div>
      <p class="muted small">{{ t('Si un groupe s’écarte nettement des autres, relisez les critères pondérés des offres concernées.') }}</p>
    </template>

    <template v-else>
      <div class="page-head"><div><h1>{{ t('Espaces clients') }}</h1><p>{{ t('Chaque client dispose de son propre espace. Un candidat n’est partagé qu’avec son accord.') }}</p></div></div>
      <div class="table-wrap"><table class="ledger"><tbody><tr v-for="client in clients" :key="client.id"><td><b>{{ client.name }}</b></td><td><a :href="`/c/${client.slug}`" target="_blank" rel="noopener">{{ t('Site carrière') }}</a></td><td class="right"><form method="post" action="/espaces/changer"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="company_id" :value="client.id"><button class="btn ghost small">{{ t('Travailler dans cet espace') }}</button></form></td></tr><tr v-if="!clients?.length"><td class="muted">{{ t('Aucun client pour le moment.') }}</td></tr></tbody></table></div>
      <form method="post" action="/espaces" class="block row resource-create"><input type="hidden" name="_token" :value="csrf"><div class="field"><label>{{ t('Nom du client') }}</label><input name="name" required></div><button class="btn">{{ t('Créer l’espace') }}</button></form>
    </template>
  </RecruiterLayout>
</template>

<style scoped>
.resource-panel { margin-bottom: 12px; }
.resource-panel > summary { cursor: pointer; font-weight: 600; padding: 4px 0; }
.resource-panel form { margin-top: 12px; }
.resource-create { align-items: flex-end; max-width: 720px; }
.resource-create .field { margin: 0; }
.resource-team-form > h2, .resource-team-form > p { grid-column: 1 / -1; }
.resource-team-form { align-items: end; }
.right { text-align: right; }
</style>
