# Architecture de TalentHub

## Vue d'ensemble

TalentHub est une application Laravel 11 ou 12 qui sert quatre publics depuis une seule base de code :

| Public | Entrée | Authentification | Contexte d'entreprise |
|---|---|---|---|
| Recruteurs, managers, cabinets | `/tableau-de-bord` et suivantes | Session Laravel | Entreprise de l'utilisateur (ou espace client d'un cabinet) |
| Candidats | `/suivi/{jeton}` | Jeton aléatoire de 48 caractères par candidature | Entreprise de la candidature |
| Visiteurs du site carrière | `/c/{slug}` ou domaine propre | Aucune | Entreprise de l'adresse |
| Logiciels tiers | `/api/v1` | JWT de 15 minutes et jeton de renouvellement, ou jeton personnel | Entreprise du compte |

Le service TalentHub lui-même passe par `/console` (supervision sans accès aux candidats) et, pour le support,
par un mode lecture seule tracé page par page.

## Cloisonnement entre entreprises

1. **Base de données.** Chaque table de données d'entreprise a une colonne `company_id`. Le trait `BelongsToCompany`
   ajoute `TenantScope` au modèle : toute requête est filtrée par `Tenant::id()`. Sans entreprise courante, une requête
   web ne renvoie rien (`WHERE 1 = 0`). Seules les commandes artisan travaillent sans filtre.
2. **Contexte.** Le contexte est posé par un middleware, jamais par un paramètre modifiable : `ResolveTenant` (session),
   `ResolvePublicTenant` (adresse), `ResolvePortal` (jeton de suivi), `ApiToken` (jeton).
3. **Index de recherche.** `search_documents` porte `company_id` ; toute recherche est filtrée sur l'entreprise courante.
4. **Fichiers.** Chemins préfixés par l'entreprise (`cv/{id}/...`, `notes/{id}/...`, `logos/{id}/...`), chiffrés au repos,
   et le contrôleur vérifie le préfixe avant de servir.
5. **Caches.** Le seul cache applicatif est celui des agendas iCalendar, indexé par adresse d'agenda, sans donnée d'entreprise.
6. **Tests d'étanchéité.** `tests/Feature/RouteIsolationSweepTest.php` parcourt toutes les routes de l'espace recruteur avec
   les identifiants d'une autre entreprise et vérifie qu'aucune ne répond ni ne modifie de données.

## Composants

- `app/Services/Matching` : moteur de correspondance et enregistrement des scores (voir `docs/scoring.md`).
- `app/Services/Cv` : extraction du texte (TXT, DOCX, PDF, OCR facultatif) et des champs.
- `app/Services/Scheduling` : recherche de créneaux, agendas (iCalendar, CalDAV), export `.ics`.
- `app/Services/PipelineService.php` : changements d'étape, règles de passage automatique, refus, retrait.
- `app/Services/Retention.php` : anonymisation (voir `docs/retention.md`).
- `app/Services/SearchIndex.php` : index Meilisearch distinct par entreprise, alimenté par `IndexCandidate`, avec repli SQL `search_documents`.
- `app/Jobs` : `ProcessApplication` (analyse du CV, score, passage automatique), `SendMessage`, `IndexCandidate`,
  `PublishInterviewToCalendars`, `PushOfferToBoards`.
- `app/Contracts/SignatureProvider.php` : point d'extension de la signature électronique.

## Traitements asynchrones

Tout ce qui est lent passe par la file d'attente : analyse de CV et score, envoi des e-mails, indexation de recherche,
publication dans les agendas CalDAV, diffusion des offres. Les tâches planifiées (`routes/console.php`) gèrent la purge de
conservation, la clôture des offres, les rappels d'entretien, la détection des conflits d'agenda, la facturation et les
alertes de quota. En développement, `QUEUE_CONNECTION=sync` exécute tout immédiatement.

## Intégrations

| Besoin | Implémentation de référence | Pour aller plus loin |
|---|---|---|
| Agendas | iCalendar en lecture, CalDAV lecture et écriture, flux `.ics` | Fournisseurs propriétaires via `CalendarProvider` |
| Diffusion des offres | Flux JSON et XML, point d'entrée signé HMAC, API de dépôt de candidature par canal | Connecteurs par site d'emploi |
| Signature électronique | `InternalSignature` (nom saisi, horodaté) | Prestataire qualifié via `SignatureProvider` |
| Visioconférence | Lien Jitsi | Salle intégrée |

## Données et infrastructure

MySQL 8 ou PostgreSQL 15 (SQLite en développement). Redis pour le cache, les files et les verrous (`CACHE_STORE=redis`,
`QUEUE_CONNECTION=redis`). Stockage objets compatible S3 : `TALENTHUB_DISK=s3` (RustFS en recette). Conteneurs : `Dockerfile`
et `docker-compose.yml`. Intégration continue : `.github/workflows/ci.yml`. Trois environnements types :
`.env.example.dev`, `.env.example.recette`, `.env.example.production`.

## Écart avec le cahier

Le cahier demande une application monopage React 18 ou Vue 3 en TypeScript pour l'espace recruteur. Les parcours
recruteur passent par Inertia et des composants Vue 3 TypeScript, y compris les fiches et formulaires métier. Les pages
carrière publiques et le portail candidat restent rendus côté serveur. Voir le README pour l'état des essais de recette.
