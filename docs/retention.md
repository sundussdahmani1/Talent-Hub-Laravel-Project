# Politique de conservation et de confidentialité

## Base légale et consentement

À la candidature, le candidat coche son consentement. TalentHub enregistre la date, la finalité (« Traitement de
candidature chez X ») et la date de fin de conservation. Sans consentement, la candidature est refusée.

## Durée de conservation

Chaque entreprise fixe sa durée dans ses paramètres (24 mois par défaut, de 1 à 60). Elle est recalculée à chaque
nouvelle candidature du même candidat.

## Purge automatique

La tâche `talenthub:purge` tourne chaque nuit à 02h30. Pour tout candidat dont la durée est échue et qui n'a plus de
candidature en cours :

| Donnée | Traitement |
|---|---|
| Identité, e-mail, téléphone, ville, formation, étiquettes | Effacés |
| CV (fichier chiffré) et texte extrait | Supprimés |
| Lettre de motivation, réponses aux questions, lettre d'offre, signature | Effacées |
| Messages échangés | Supprimés |
| Notes et pièces jointes | Corps remplacé par « [supprimé] », fichiers supprimés |
| Commentaires d'évaluation | Effacés (les notes chiffrées restent) |
| Lien de suivi | Régénéré : l'ancien lien ne fonctionne plus |
| Candidature (étape, dates, source, score, motif de refus) | **Conservée**, sans lien avec une personne identifiable |
| Entrée d'index de recherche et jeton d'accès au portail candidat | Supprimés |

Les statistiques agrégées (entonnoir, délais, sources, coût par embauche) et les références croisées restent donc exactes.
Chaque anonymisation est inscrite au journal d'audit.

## Droits des candidats

Depuis son lien de suivi, le candidat peut télécharger ses données (JSON), retirer sa candidature ou supprimer ses données
(même anonymisation que ci-dessus). Un recruteur peut aussi exporter ou supprimer les données d'un candidat depuis sa fiche.

## Partage entre cabinet et client

Un cabinet ne peut transmettre un candidat à un client qu'après un accord explicite du candidat, recueilli par e-mail. Sans
accord, rien n'est copié.

## Accès et traçabilité

Le journal d'audit enregistre les consultations de profils et de candidatures, les téléchargements de fichiers, les exports,
les changements de décision, les changements de rôle et de paramètres. L'accès support du service TalentHub est en lecture
seule, demande un motif et enregistre chaque page consultée.

## Surveillance

La console du service affiche le nombre de profils qui dépassent leur durée de conservation sans avoir été purgés : un chiffre
différent de zéro signale que la tâche planifiée ne tourne pas.
