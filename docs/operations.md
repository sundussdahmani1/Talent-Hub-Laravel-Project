# Guide d'exploitation

## Environnements

| Environnement | Fichier modèle | Usage |
|---|---|---|
| Développement | `.env.example.dev` | Poste local, SQLite, e-mails dans le journal, tout en synchrone |
| Recette | `.env.example.recette` | Serveur de test : MySQL, Redis, RustFS compatible S3, Mailpit, limite de débit relevée pour les tests de charge |
| Production | `.env.example.production` | MySQL ou PostgreSQL, Redis, S3, SMTP réel, `APP_DEBUG=false` |

## Démarrage avec Docker

```bash
cp .env.example.recette .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Services : application (nginx + php-fpm), `worker` (file d'attente), `scheduler` (tâches planifiées), MySQL 8, Redis 7,
RustFS compatible S3 (ports 9000 et 9001), Mailpit (boîte de réception de test, port 8025).

## Tâches planifiées

`php artisan schedule:run` chaque minute (service `scheduler` dans Docker, ou cron).

| Tâche | Fréquence | Rôle |
|---|---|---|
| `talenthub:close-expired` | 00h10 | Clôture les offres échues |
| `talenthub:purge` | 02h30 | Anonymise les candidats échus |
| `talenthub:bill` | 03h00 | Émet les factures de renouvellement |
| `talenthub:quota-alerts` | 08h00 | Prévient les administrateurs à 80 % d'un quota |
| `talenthub:remind` | Toutes les heures | Rappels d'entretien à 24 h |
| `talenthub:check-conflicts` | Toutes les 30 minutes | Conflits avec les agendas externes |

## File d'attente

`php artisan queue:work --tries=3`. Sans worker en production, les CV ne sont pas analysés et les e-mails ne partent pas.
Surveillez `failed_jobs` (`php artisan queue:failed`).

## E-mails

Chaque entreprise renseigne son adresse d'envoi. Dans Paramètres, « Vérifier SPF, DKIM et DMARC » contrôle les
enregistrements DNS du domaine. Sans eux, les messages aux candidats risquent d'arriver en indésirables.

## Sauvegardes

Sauvegarder la base **et** le disque de fichiers (`storage/app/private` ou le seau S3), ainsi que `APP_KEY` : les fichiers
sont chiffrés avec cette clé, une sauvegarde sans la clé est inutilisable. Ne changez pas `APP_KEY` en production.

## Surveillance

- `/up` : santé de l'application.
- Console du service : profils non purgés au-delà de leur durée, factures à payer.
- Journal `storage/logs/laravel.log` : échecs d'envoi, d'analyse de CV, de synchronisation d'agenda.

## Mesures de performance

```bash
php artisan talenthub:make-dataset --count=500 && php artisan talenthub:benchmark
php artisan talenthub:benchmark-search --count=5000000 --sample=100 --batch=1000 --cleanup
k6 run -e BASE_URL=https://recette.exemple.ma -e SLUG=atlas-digital -e OFFER=developpeur-laravel tests/load/apply.js
```

Pour le test de charge, relevez `TALENTHUB_APPLY_PER_MINUTE` en recette (la limite par défaut est de 10 par minute et par
adresse IP). Le cahier vise 3 000 candidatures par minute : dimensionnez les workers de file d'attente en conséquence.

## Moteur de recherche externe

Meilisearch est activé avec `MEILISEARCH_ENABLED=true`, `MEILISEARCH_HOST` et une `MEILISEARCH_KEY` privée. Les tâches
`IndexCandidate` alimentent un index distinct par entreprise. La table `search_documents` reste le repli SQL et la source
du réindexage. L'indexation est asynchrone; surveillez la file et les erreurs Meilisearch dans les journaux.

Le banc `talenthub:benchmark-search` crée un index isolé et charge des documents synthétiques. Son p95 mesure le moteur
uniquement, pas le temps complet de la page ni la pertinence métier. Il peut charger 5 millions de documents et consomme
des ressources; exécutez-le seulement sur une machine de recette dimensionnée. Ajoutez `--cleanup` pour supprimer l'index
de banc après la mesure. Pour le trafic d'application, le script k6 mesure les candidatures à 50 requêtes/s.

Mesure locale du 29 décembre 2026, sur Docker Desktop (12 CPU, 4,25 Gio attribués) : 5 000 000 documents synthétiques
ont été indexés; 100 recherches ont donné un p95 de 31,86 ms et un maximum de 58,04 ms. L’index de banc a été supprimé.
Avec PHP-FPM réglé à 16 processus et six workers Redis, le parcours k6 a tenu 50 candidatures/s pendant deux minutes :
6 001 contrôles réussis, aucune itération perdue, 0 % d’échec HTTP et un p95 de 87,04 ms pour les requêtes, sous le
seuil du script de 1 500 ms. La file Redis était vide à la fin. Il s’agit d’une mesure sur une recette locale avec des
données synthétiques, pas d’une certification de capacité de production.
