<?php

namespace App\Services;

use App\Models\Availability;
use App\Models\Company;
use App\Models\MessageTemplate;
use App\Models\PipelineStage;
use App\Models\Scorecard;
use App\Models\User;
use App\Support\Tenant;

/** Prépare un nouvel espace : étapes types, modèles de messages, grille d'évaluation et horaires par défaut. */
class CompanyBootstrap
{
    public function run(Company $company, ?User $admin = null): void
    {
        Tenant::within($company->id, function () use ($company) {
            $templates = [];
            foreach ($this->templates() as $kind => [$name, $subject, $body]) {
                $templates[$kind] = MessageTemplate::create(compact('name', 'kind', 'subject', 'body'));
            }

            $scorecard = Scorecard::create([
                'name' => 'Entretien général',
                'criteria' => [
                    ['label' => 'Compétences techniques', 'weight' => 3],
                    ['label' => 'Communication', 'weight' => 2],
                    ['label' => 'Motivation et adhésion au poste', 'weight' => 2],
                    ['label' => 'Esprit d\'équipe', 'weight' => 1],
                ],
            ]);

            foreach (config('talenthub.default_stages') as $i => $stage) {
                PipelineStage::create($stage + [
                    'position' => $i + 1,
                    'scorecard_id' => in_array($stage['kind'], ['phone', 'interview'], true) ? $scorecard->id : null,
                    'auto_template_id' => $stage['kind'] === 'screen' ? $templates['invite']->id : null,
                ]);
            }
        });

        if ($admin) {
            $this->defaultHours($admin);
        }
    }

    public function defaultHours(User $user): void
    {
        if ($user->availabilities()->exists()) {
            return;
        }
        foreach (range(1, 5) as $day) {
            foreach ([['09:00', '12:30'], ['14:00', '17:30']] as [$from, $to]) {
                Availability::create(['user_id' => $user->id, 'weekday' => $day, 'start_time' => $from, 'end_time' => $to]);
            }
        }
    }

    private function templates(): array
    {
        return [
            'invite' => ['Accusé de réception', 'Votre candidature : {{offre}}', "Bonjour {{candidat}},\n\nNous avons bien reçu votre candidature pour le poste de {{offre}} chez {{entreprise}}. Nous l'étudions et reviendrons vers vous rapidement.\n\nVous pouvez suivre son avancement ici : {{lien_suivi}}\n\nCordialement,\nL'équipe {{entreprise}}"],
            'rejection' => ['Réponse négative', 'Suite à votre candidature : {{offre}}', "Bonjour {{candidat}},\n\nMerci de l'intérêt porté à {{entreprise}}. Après étude de votre dossier, nous ne donnons pas suite à votre candidature pour le poste de {{offre}}.\n\nNous conservons votre profil selon la durée indiquée lors de votre candidature, et vous pouvez demander sa suppression à tout moment depuis {{lien_suivi}}.\n\nNous vous souhaitons une bonne continuation.\nL'équipe {{entreprise}}"],
            'test' => ['Invitation à un test', 'Un test en ligne vous attend : {{offre}}', "Bonjour {{candidat}},\n\nPour poursuivre votre candidature au poste de {{offre}}, nous vous invitons à passer un test en ligne. Il se lance depuis votre espace de suivi, quand vous êtes prêt : {{lien_suivi}}\n\nCordialement,\nL'équipe {{entreprise}}"],
            'interview' => ['Proposition d\'entretien', 'Choisissez votre créneau d\'entretien : {{offre}}', "Bonjour {{candidat}},\n\nNous aimerions vous rencontrer pour le poste de {{offre}}. Plusieurs créneaux vous sont proposés, choisissez celui qui vous convient : {{lien_suivi}}\n\nCordialement,\nL'équipe {{entreprise}}"],
            'reminder' => ['Rappel d\'entretien', 'Rappel : votre entretien a lieu bientôt', "Bonjour {{candidat}},\n\nUn rappel pour votre entretien concernant le poste de {{offre}}. Tous les détails, dont le lien de visioconférence, sont dans votre espace : {{lien_suivi}}\n\nÀ bientôt,\nL'équipe {{entreprise}}"],
            'offer' => ['Offre d\'embauche envoyée', 'Votre proposition d\'embauche : {{offre}}', "Bonjour {{candidat}},\n\nC'est avec plaisir que nous vous proposons de rejoindre {{entreprise}} au poste de {{offre}}. Vous pouvez lire la proposition et la signer en ligne : {{lien_suivi}}\n\nCordialement,\nL'équipe {{entreprise}}"],
            'offer_letter' => ['Modèle de lettre d\'offre', 'Proposition d\'embauche', "{{entreprise}}\n\nObjet : proposition d'embauche, poste de {{offre}}\n\n{{candidat}},\n\nNous avons le plaisir de vous proposer le poste de {{offre}} au sein de {{entreprise}}.\n\nLes conditions détaillées (rémunération, date de début, période d'essai) seront précisées ici avant l'envoi.\n\nPour accepter, signez cette proposition depuis votre espace de suivi.\n\nCordialement,\nLa direction"],
        ];
    }
}
