# TalentHub

![Écran de connexion TalentHub](public/img/talenthub-login.png)

TalentHub est une plateforme de recrutement multi-entreprises construite avec Laravel 12, PHP 8.4.1+, Inertia, Vue 3 et TypeScript. Les pages carrière et le portail candidat sont rendus côté serveur. L’espace recruteur utilise des pages Vue pour les listes, détails et formulaires métier; les pages d’administration internes conservées en Blade restent distinctes du parcours recruteur.

![TalentHub](public/img/logo.png)

## Démarrage rapide sous Windows

Décompressez l’archive, ouvrez PowerShell dans le dossier qui contient `artisan`, puis exécutez :

```powershell
composer install
Copy-Item .env.example .env
New-Item -ItemType File -Force database\database.sqlite | Out-Null
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Ouvrez ensuite `http://127.0.0.1:8000`. Il faut PHP 8.4.1 ou plus récent, Composer et Node.js 20.19 ou plus récent avec npm. SQLite est configuré par défaut; l’extension PHP `pdo_sqlite` doit être activée. Pour le rechargement à chaud du frontend, lancez `npm run dev` dans un deuxième terminal. L’OCR des images de CV nécessite Tesseract.

## Environnement Docker

Depuis la racine du projet, copiez `.env.example.recette` vers `.env`, remplacez les secrets de développement, en particulier `MEILISEARCH_KEY`, puis lancez :

```powershell
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

L’application est disponible sur le port 8080. MinIO utilise les ports 9000 et 9001; Mailpit utilise le port 8025. Meilisearch est accessible aux conteneurs sur `http://meilisearch:7700`; ne l’exposez pas sur un réseau public.

Si la base contient déjà des candidats, activez Meilisearch puis lancez `php artisan talenthub:reindex`. L’indexation est asynchrone et crée un index par entreprise (`talenthub_company_{id}`). L’index SQL reste disponible en solution de repli. Sauvegardez le volume `meili_data` avec la base. La commande `php artisan talenthub:benchmark-search --count=5000000 --sample=100 --cleanup` mesure la latence de recherche sur des données synthétiques; elle ne mesure ni la pertinence réelle ni la latence complète d’une page.

## Frontend et tests

L’entrée Inertia/Vue est `resources/js/app.ts`. Les pages Vue se trouvent dans `resources/js/Pages`, la navigation dans `resources/js/layouts` et les styles dans `resources/js/styles/app.css`.

```powershell
npm run build
npm test
npx playwright install chromium
npm run test:e2e
```

La suite Vitest contient actuellement deux assertions. Le parcours Playwright utilise Chromium, démarre le serveur Laravel et nécessite les comptes de démonstration créés par `php artisan migrate --seed`.

## Comptes de démonstration

Mot de passe commun : `talenthub-demo`.

| Compte | Rôle |
|---|---|
| `sara@atlas.test` | Administratrice d’Atlas Digital |
| `yassine@atlas.test` | Recruteur |
| `meryem@atlas.test` | Responsable de recrutement |
| `karim@sahara.test` | Administrateur de Sahara Logistics |
| `houda@captalents.test` | Cabinet de recrutement |
| `admin@talenthub.test` | Administrateur du service |

Page carrière d’Atlas : `http://localhost:8000/c/atlas-digital`.

## Exploitation et vérifications

En production, planifiez `php artisan schedule:run` chaque minute et exécutez un worker avec `php artisan queue:work`. Les commandes disponibles comprennent `talenthub:purge`, `talenthub:remind`, `talenthub:close-expired`, `talenthub:check-conflicts`, `talenthub:bill`, `talenthub:quota-alerts`, `talenthub:reindex`, `talenthub:make-dataset`, `talenthub:benchmark` et `talenthub:benchmark-search`.

Lancez les tests PHP avec `php artisan test`, les tests unitaires frontend avec `npm test` et le parcours navigateur avec `npm run test:e2e`. La couverture backend inclut notamment l’isolation entre entreprises, le suivi des candidatures, la conservation des données, les rôles, l’analyse de CV, les jetons JWT, le matching, les doublons et la planification des entretiens.

## Vérifications récentes

Les dernières vérifications automatisées enregistrées passent : 58 tests PHP (308 assertions), build Vue/TypeScript, 2 tests Vitest, parcours Playwright avec changement FR/EN/AR, audit Pa11y sur 5 pages sans erreur et build Docker. Le workflow GitHub Actions a réussi pour `tests`, `e2e`, `accessibility` et `docker`.

Le 29 décembre 2026, un test isolé a confirmé l’envoi d’un courriel Laravel vers Mailpit. Le message a été reçu puis supprimé. Le disque S3 de Laravel a aussi réussi une écriture, une lecture et une suppression avec un serveur S3Mock temporaire. Cela vérifie l’adaptateur S3, mais pas MinIO lui-même : Docker n’a pas pu récupérer l’image MinIO depuis les registres disponibles. Le `.env` et les conteneurs existants n’ont pas été modifiés.

La politique de conservation, l’architecture, le scoring, l’exploitation et l’API sont documentés dans `docs/retention.md`, `docs/architecture.md`, `docs/scoring.md`, `docs/operations.md` et `docs/openapi.yaml`.
