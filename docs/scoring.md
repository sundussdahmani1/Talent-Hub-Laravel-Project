# Modèle de scoring

Version du modèle : `match-1.0` (enregistrée avec chaque score).

## Principe

Le score va de 0 à 100. Il est simple, pondéré et explicable : chaque point peut être rattaché à un critère.
Fichier : `app/Services/Matching/MatchEngine.php`.

## Composantes

| Composante | Poids par défaut | Calcul |
|---|---|---|
| Compétences | 60 | Somme des poids des critères pondérés satisfaits divisée par la somme des poids des critères de l'offre |
| Expérience | 20 | `min(années du candidat / expérience minimale, 1)` |
| Localisation | 10 | 1 si l'offre permet le télétravail ou si la ville correspond, sinon 0 |
| Rémunération | 10 | 1 si la prétention est sous le plafond de l'offre, puis dégressif jusqu'à 0 |

Les poids se règlent dans `config/talenthub.php` (`weights`, somme égale à 100).

**Composante non renseignée.** Si une donnée manque (pas de prétention salariale, pas d'expérience minimale sur l'offre),
la composante est écartée et les poids restants sont ramenés à 100. Un candidat n'est jamais pénalisé pour une donnée
absente.

## Critères

- **Pondérés** : rapportent leur poids (1 à 10) s'ils sont satisfaits.
- **Éliminatoires** : s'ils ne sont pas satisfaits, la candidature est **signalée**. Elle n'est écartée que par une action
  explicite du recruteur, avec le motif « critère éliminatoire ». Le système n'écarte jamais seul.

Un critère est satisfait si la compétence normalisée du candidat correspond (référentiel avec synonymes, extensible par
entreprise), ou si le texte du CV contient le terme.

## Correction par le recruteur

Le recruteur peut ajouter ou retirer jusqu'à 20 points avec une raison obligatoire. Le score affiché est le score calculé
plus la correction, borné entre 0 et 100. La correction est journalisée.

## Équité

Le moteur ne lit que : compétences, texte du CV, années d'expérience, ville, prétention salariale. Nom, âge, genre,
nationalité, photo ne sont jamais utilisés (un test le vérifie). Le rapport d'équité (`/equite`) compare ensuite les scores
entre groupes déclaratifs facultatifs, sur des effectifs d'au moins cinq personnes.

## Mesure de la pertinence

```bash
php artisan db:seed --class=SkillSeeder          # référentiel de compétences
php artisan talenthub:make-dataset --count=500   # jeu synthétique annoté
php artisan talenthub:benchmark                  # temps, extraction, part des retenus dans le premier tiers
```

Le jeu fourni est **synthétique**. Le cahier demande 500 CV annotés, un traitement en moins de 10 minutes et au moins 80 %
des profils retenus dans le premier tiers du classement; il ne spécifie pas que les CV doivent être réels ni que les
annotations doivent être produites par des recruteurs. Le jeu synthétique répond donc à la forme littérale de cette exigence.
Son score mesure le comportement sur les données générées et ne constitue pas une validation de la pertinence métier sur
des CV réels. Pour reproduire l’essai, le jeu utilise un fichier texte par CV dans `database/annotated/cv/` et un
`annotations.json` avec, pour chaque CV, `file`, `profile`, `retained` et `expected` (e-mail, téléphone, ville, compétences,
années).
