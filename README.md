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

## État de conformité au cahier des charges

La conformité à 100 % n’est pas certifiée. Le code et les essais locaux couvrent une grande partie du périmètre, mais les critères de recette suivants restent ouverts :

- **Application monopage du recruteur :** les pages de détail des offres, candidatures et candidats, ainsi que les formulaires de configuration de l’entreprise et du profil, sont désormais des composants Vue natifs via Inertia. Les pages carrière publiques restent rendues côté serveur comme demandé.
- **Langues :** les interfaces Vue et Blade sont traduites en français, anglais et arabe. Les écrans recruteur passent en RTL en arabe. Les noms, descriptions et autres contenus saisis par les utilisateurs restent dans la langue dans laquelle ils ont été saisis.
- **Pertinence du matching :** le cahier demande un jeu de 500 CV annotés, traités en moins de 10 minutes, et un objectif de pertinence d’au moins 80 % des profils retenus dans le premier tiers. Il ne précise pas que les CV doivent être réels ni que les annotations doivent être humaines. Le jeu fourni reste donc synthétique et permet de vérifier le critère sur ce jeu; son résultat ne démontre pas à lui seul la pertinence métier sur des CV réels. Voir `docs/scoring.md`.
- **Performance à l’échelle :** sur Docker Desktop local (12 CPU, 4,25 Gio attribués), le banc Meilisearch a indexé 5 millions de documents synthétiques; le p95 de 100 recherches était de 31,86 ms, sous la cible de 800 ms. Avec PHP-FPM réglé à 16 processus et six workers Redis, le parcours k6 a tenu 50 candidatures par seconde pendant deux minutes : 6 001 contrôles réussis, zéro itération perdue, zéro échec HTTP, p95 de 87,04 ms; la file était vide après le test. Ces chiffres décrivent cette recette locale et ses données synthétiques; ils ne certifient pas une capacité de production ni la pertinence métier.
- **Autres essais de recette :** les contrôles locaux passent : 58 tests PHP (308 assertions), build Vue/TypeScript, 2 tests Vitest, parcours Playwright du recruteur avec changement FR/EN/AR, audit Pa11y (5 pages, 0 erreur) et build Docker. Le dernier workflow GitHub Actions est passé pour les jobs `tests`, `e2e`, `accessibility` et `docker`; `deploy-recette` a été ignoré hors branche `recette`. Les intégrations avec des services externes et leur configuration réelle restent à valider dans l’environnement de recette.

La politique de conservation, l’architecture, le scoring, l’exploitation et l’API sont documentés dans `docs/retention.md`, `docs/architecture.md`, `docs/scoring.md`, `docs/operations.md` et `docs/openapi.yaml`.
