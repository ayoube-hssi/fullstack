# Changelog
## [Phase 14 - Recette et livraison] - 2026-12-15

### Added
- docs/recette.md : script de recette F1–F11 (préconditions, étapes, résultats attendus, statut/preuves), jeu de démonstration (comptes/rôles) et liste des captures à produire.
- docs/phase14-commands.md : preuves d'exécution (état runtime, requêtes SQL comptes/rôles/statuts événements, smoke API, tests Feature/complets).
- docs/recette/captures/.gitkeep : emplacement des captures GUI de recette.

### Changed
- README.md : passage en Phase 14, ajout des comptes de démonstration et de la section « Limitations connues ».

### Verification
- Smoke API : GET /up => 200, GET /api/v1/events => 200.
- Jeu de démo vérifié en base : admin/organisateurs/participant seedés + événements couvrant draft/published/cancelled/completed.
- Backend tests : 84 passed (475 assertions) (Feature) ; 112 passed (537 assertions) (suite complète).
## [Phase 13 - Documentation et déploiement] - 2026-12-15

### Added

- Documentation d'architecture (docs/architecture.md) et guide de déploiement (docs/deployment.md, variables de production, reverse proxy same-origin, procédure sans interruption, rollback, monitoring).
- Export API généré par Scribe : docs/openapi.yaml et docs/postman-collection.json (configuration backend/config/scribe.php, UI locale /docs).
- Dockerfiles de production : docker/php/Dockerfile.prod (multi-stage, Composer --no-dev, PHP-FPM, expose_php=Off), docker/nginx/Dockerfile + docker/nginx/default.conf, docker/frontend/Dockerfile + docker/frontend/nginx.conf.
- docker-compose.prod.yml (stack prod-like php/nginx/frontend/mysql/redis) et .dockerignore.
- frontend/README.md et index de documentation mis à jour (README.md).
- docs/phase13-commands.md.

### Changed

- CI GitHub Actions renforcée : Pint (--test), Larastan (phpstan analyse),
  pm run test --if-present, en plus des audits/build/tests existants.
- docs/api.md relié aux exports Scribe/OpenAPI/Postman ; backend/README.md mis à jour (qualité, doc API, production).
- backend/app/Logging/RedactSensitiveProcessor.php simplifié (conditions redondantes supprimées), comportement de masquage inchangé.
- backend/config/scribe.php rendu compatible production (Scribe absent en --no-dev) via garde class_exists(...).

### Verification

- php artisan scribe:generate --no-interaction : spec OpenAPI + collection Postman générées (All done ... /docs).
- docker compose exec -T -w /var/www php ./vendor/bin/pint --test : PASS.
- docker compose exec -T -w /var/www php ./vendor/bin/phpstan analyse --memory-limit=512M : [OK] No errors.
- docker compose exec -T -w /var/www php php artisan test : 112 passed (537 assertions).
- docker compose exec -T -w /app node npm run lint : PASS.
- docker compose exec -T -w /app node npm run build : PASS (warning chunk > 500 kB existant).
- docker compose -f docker-compose.prod.yml config --quiet : PASS (validation statique, variables requises fournies).
- Déploiement de test prod-like local (Docker Compose) vérifié : build image PHP prod OK, migrate --force (11 migrations DONE), config/route/view cache OK, curl http://localhost:8080/up => 200, curl http://localhost:8080/api/v1/events => 200 JSON:API.
- CI GitHub verte (run distant) et déploiement sur cible réelle : non exécutés ici (pas d'autorisation de push/commit explicite, pas de cible/credentials fournis).

## [Phase 12 - Durcissement final et tests globaux] - 2026-12-14

### Added

- Middleware global `AddSecurityHeaders` et configuration `config/security.php` : `nosniff`, `DENY`, `Referrer-Policy`, `Permissions-Policy`, CSP avec origines `connect-src` dérivées de `FRONTEND_URL`/`APP_URL`, HSTS configurable, suppression de `X-Powered-By`.
- `backend/tests/Feature/SecurityHeadersTest.php`, `backend/config/sanctum.php` (expiration PAT 1440 min), `backend/.env.production.example` et variables HSTS/Secure cookie dans `.env.example`.
- `app/Logging/RedactSensitiveProcessor.php` + test unitaire : masquage des mots de passe, tokens, secrets, e-mails et téléphones dans les canaux de logs.
- Gestion JSON:API générique des erreurs inattendues (500 sans stack trace) + `ApiErrorHandlingTest` ; gestion dédiée de `ThrottleRequestsException` (statut 429 et `Retry-After` préservés) et de `HttpExceptionInterface` (statuts HTTP délibérés 403/404/409… préservés sans exposer les messages).
- Script reproductible `backend/scripts/load_registration.php` : 20 inscriptions concurrentes sur capacité 1 avec nettoyage automatique.
- CI `.github/workflows/ci.yml` : `composer audit`, `php artisan test`, `npm audit`, lint/build et contrôle `composer install --no-dev`.
- `docs/security.md` (checklist §4.3 complète, en-têtes, droits MySQL minimum, procédure de suppression des comptes de test) et `docs/phase12-commands.md`.

### Changed

- Mise à jour des dépendances : Laravel 13.46.0, Fortify 1.45.0, Sanctum 4.5.0, Spatie Permission 8.6.1, Larastan 3.16.0, Boost 2.11.1, PHPUnit 12.5.48 ; `composer audit` et `npm audit` sans vulnérabilité.
- `docker/php/Dockerfile` : `expose_php=Off`.
- Remplacement du dernier `whereRaw` par `whereKey(null)` dans `EloquentEventRepository`.
- Accessibilité : `aria-label` sur les barres de progression, `CardTitle as="h1"` sur Connexion/Détail événement, libellés FR de remplissage.

### Verification

- `curl -I http://localhost:8000/api/v1/events` : en-têtes conformes, HSTS présent, pas de `X-Powered-By`.
- Test de charge : `201:1`, `409:19`, `confirmed_registrations:1`, `reserved_count:1`, `pass:true` (nettoyage vérifié : 22 events / 41 users / 150 registrations / 0 token).
- Restauration MySQL : dump restauré dans `events_restore_test`, `migrate --force` → `Nothing to migrate`, counts identiques (22/41/150/7), base scratch supprimée.
- Lighthouse accessibility : 100 sur accueil, catalogue, connexion, détail événement, tableau de bord et mes événements (`FAILED_AUDITS none`).
- Backend : `112 passed (537 assertions)` ; frontend `npm run lint` et `npm run build` PASS (hôte Node 26.13.1) ; Pint PASS sur les 11 fichiers PHP modifiés.

## [Phase 11 - Gestion des inscriptions et tableau de bord] - 2026-12-13

### Added

- Endpoints privés `GET /api/v1/me/events` (liste organisateur, brouillons inclus), `GET /api/v1/me/events/{event}` (détail propriétaire, brouillons inclus) et `GET /api/v1/me/stats` (compteurs strictement scopés à l'utilisateur connecté).
- Pages participant : `/mes-inscriptions` (liste paginée, statut, lien événement, annulation avec `Dialog` de confirmation et toast) et `/tableau-de-bord` (cartes statistiques, taux de remplissage `Progress`, accès rapides).
- Pages organisateur : `/mes-evenements` (tableau, recherche debounce 300 ms, filtre statut, taux de remplissage, actions Modifier/Publier/Annuler/Voir les inscriptions), formulaire création/édition React Hook Form + Zod (`ends_at > starts_at`, date limite avant le début, aperçu du slug), page `/mes-evenements/:id/participants` (recherche, filtre statut, export CSV).
- Modale de confirmation d'inscription avec récapitulatif et conditions sur la page détail événement, toasts succès/erreur pour inscription, annulation, création, publication et annulation d'événement.
- Primitives UI locales : `dialog`, `table`, `progress`, `select`, `textarea`, `toast` et composant `Pagination` réutilisable.
- Garde `RequirePermission` (refus FR « Vous n'avez pas accès à cette page. ») et liens de navigation authentifiés (tableau de bord, mes inscriptions, mes événements).
- `MeEventController`, `MeStatsController`, tests `MeDashboardApiTest` (scope organisateur, brouillons, stats, 401/403).
- `docs/phase11-commands.md`.

### Changed

- `EventResource` expose `category_id` et `organizer_id`.
- `config/cors.php` expose `Content-Disposition` pour récupérer le nom réel des exports CSV.
- Client API frontend factorisé (`http.js` : JSON/CSRF/timeout/blob + message d'erreur) et clients `eventsApi`/`registrationsApi`/`statsApi` étendus.

### Verification

- `docker compose exec -T -w /app node npm run lint` (PASS).
- `docker compose exec -T -w /app node npm run build` (PASS, warning chunk > 500 kB uniquement).
- `docker compose exec -T -w /var/www php php artisan test` (PASS, 109 tests / 504 assertions).
- E2E Playwright Edge headless `smoke_p11_e2e.mjs` : `RESULT=PASS` (création → publication → inscription → participants → annulation, validation dates, export CSV, refus participant).

## [Phase 10 - Catalogue public + détail événement] - 2026-12-12

### Added

- Endpoint public `GET /api/v1/categories` pour alimenter le filtre catégorie du catalogue.
- Page catalogue `/evenements` (TanStack Query, clé `['events','list',filters]`) avec recherche debounce 300 ms, filtres catégorie/période/statut/disponibilité, tri, pagination, URL query params partageables, états FR (skeleton, vide, erreur + réessayer).
- Page détail `/evenements/:slug` avec informations complètes, image signée, CTA inscription conditionnel, compteur places restantes optimiste avec rollback, et titre page FR.
- Client API `registrationsApi` (CSRF + register/cancel/mine) et intégration route détail.

### Changed

- `EventFilterData` accepte les paramètres de recherche `q` / `filter[q]` / `filter[search]`.
- `RegistrationResource` expose `event_id` et `user_id` dans les attributs.
- Client Axios frontend: pas de `Content-Type` par défaut sur GET (évite préflight navigateur bloquant); JSON explicite sur mutations.
- Mutation inscription/annulation: appel `fetch` same-origin (credentials + CSRF + timeout) pour fiabilité navigateur.

### Verification

- `docker compose exec -T -w /app node npm run lint` (PASS).
- `docker compose exec -T -w /app node npm run build` (PASS, warning chunk > 500 kB uniquement).
- `docker compose exec -T -w /var/www php php -l ...` (PASS sur fichiers PHP modifiés).
- Smoke Playwright E2E stable (Edge headless, `smoke_p10_e2e_final.mjs`, `RESULT=PASS`): catalogue/filtres/debounce 300 ms/URL/état vide FR/partage URL/détail/redirect connexion non-auth vérifiés; inscription `POST /api/v1/events/8/registrations` 201, compteur 14->13 (optimiste), reload affiche « Vous êtes déjà inscrit à cet événement ».

Toutes les modifications notables de ce projet sont documentées dans ce fichier.
Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et le projet adhère à [Semantic Versioning](https://semver.org/lang/fr/).

## [Unreleased]

### Added - Phase 9

- Frontend auth complet (SPA) : pages Connexion, Inscription, Mot de passe oublie, Reinitialisation, Verification e-mail, Profil.
- Schemas Zod (FR) + React Hook Form pour les formulaires auth/profil/mot de passe ; mapping des erreurs JSON:API vers les champs/messages.
- Hooks TanStack Query auth (`useMe`, login/register/logout/reset/update profile/password) avec invalidation cache et deconnexion qui vide la session cote client.
- Guards `RequireAuth` / `RequireGuest` / `RequireRole` avec skeleton de session (anti flash redirection) et gestion 401 (message FR + redirection connexion).
- Navigation header sensible a l'etat connecte (profil/deconnexion).
- `docs/phase9-commands.md`.

### Added - Phase 8

- Socle frontend React JavaScript (Vite) dans `frontend/` : alias `@`, Tailwind v4, composants shadcn-style (Button/Card/Badge/Input/Label/Skeleton), textes UI centralises en francais (`src/lib/textes.js`).
- Client API Axios (`withCredentials`, CSRF Sanctum `/sanctum/csrf-cookie` + `XSRF-TOKEN`, mapping erreurs JSON:API en francais) et modules `eventsApi` / `authApi`.
- TanStack Query, React Router, `ErrorBoundary`, page 404 francaise, layout public et pages `Accueil` / `Evenements` consommant `GET /api/v1/events` (etats chargement/vide/erreur).
- Validation frontend : `npm run lint` et `npm run build` OK ; preuve d'appel API `GET /api/v1/events` (JSON:API).
- `docs/phase8-commands.md`.

### Added - Phase 7

- Notifications asynchrones inscription/annulation : événements domaine (`RegistrationConfirmed`/`RegistrationCancelled`), listeners et job `SendRegistrationMail` (queue `mail`, `afterCommit()`, retries/backoff).
- Notifications mail en français (titre + date formatée fr) pour confirmation et annulation d'inscription.
- Rappel J-1 : `SendEventReminder` + commande `events:send-reminders` planifiée quotidiennement à 09:00 (`withoutOverlapping()`), ciblant les participants confirmés des événements publiés.
- Intégration Resend prête (`resend/resend-php`, config `MAIL_MAILER=resend` + `RESEND_API_KEY`, Mailpit conservé en local) et templates mail/notifications FR publiés.
- Tests feature Phase 7 (dispatch after-commit, pas d'envoi si transaction échoue, contenu FR, rappel J-1) et `docs/phase7-commands.md`.

### Added - Phase 6

- API inscriptions: inscription à un événement publié, annulation, listing organisateur filtré/paginé, mes inscriptions et export CSV streamé.
- Verrouillage transactionnel (lockForUpdate) + contrôle de capacité atomique pour empêcher la surréservation (réinscription supportée).
- Réconciliation de capacité (`reserved_count`) via job/commande planifiée quotidiennement.
- Tests feature (inscriptions + export CSV + règles métier) et test de concurrence capacité=1 (20 runs).
- `docs/phase6-commands.md`.

### Added - Phase 5

- API événements JSON:API : liste publique paginée/filtrée, fiche par slug, création, mise à jour brouillon, publication, annulation et suppression logique.
- `EventController`, Form Requests (`Store/Update/PublishEventRequest`), `EventResource`/`EventCollection`, filtres `EventFilterData` et `EloquentEventRepository` avec eager loading conditionnel.
- Upload de couverture sur disque privé (`private`) avec URL signée temporaire.
- Middleware `EnsureEmailIsVerified` (403 JSON) pour les actions de gestion d'événements.
- Tests feature Phase 5 (CRUD, filtres, pagination, includes, sparse fieldset, autorisations, 409, slug, couverture).
- `docs/api.md` et `docs/phase5-commands.md`.

### Added - Phase 4

- Laravel Fortify (authentification headless sous `api/v1`) et Spatie Laravel Permission (rôles `admin`, `organisateur`, `participant` et permissions fines).
- Inscription avec politique de mot de passe renforcée et rôle `participant` par défaut ; vérification e-mail obligatoire.
- Middlewares `role`, `two-factor` et `ThrottlePasswordReset` ; limiteurs 5/minute sur `/login` et `/forgot-password`.
- Routes `GET /me`, `PATCH /me`, `PUT /me/password`, `GET /admin/users` et `PATCH /admin/users/{user}/role`.
- Policies reliées aux permissions Spatie avec vérification de propriété ; aucun contournement admin.
- Tests feature d'inscription, vérification, connexion, déconnexion, réinitialisation, throttles, 2FA et accès administrateur.
- `docs/phase4-commands.md`.

### Fixed - Phase 2

- Isolation des tests : `phpunit.xml` force `DB_CONNECTION=sqlite` et `tests/TestCase.php` écrit les variables `DB_*` dans `$_ENV` / `$_SERVER` avant le démarrage de l'application. `php artisan test` ne touche plus la base MySQL de développement.

### Added - Phase 2

- Migrations `categories`, extension `users` (`phone`, `statut`), `events` et `registrations`.
- Modèles Eloquent `Category`, `Event` (soft deletes) et `Registration`, avec relations et casts de dates.
- Factories `CategoryFactory`, `EventFactory` (états `published`, `cancelled`, `completed`, `past`, `full`) et `RegistrationFactory` (états `cancelled`, `waitlisted`).
- Index composites, contrainte `UNIQUE(event_id, user_id)` et clés étrangères avec les règles `RESTRICT`, `SET NULL` et `CASCADE`.
- Seeder de démonstration : 34 utilisateurs, 5 catégories, 20 événements (10 publiés dont 4 complets, 3 brouillons, 3 annulés, 4 terminés) et 148 inscriptions.
- `docs/database.md` (MCD Mermaid, tables, index, règles de concurrence, jeu de données) et `docs/phase2-commands.md`.
- Tests `SchemaAndSeedTest` : couverture des statuts, cohérence de `reserved_count`, unicité d'inscription et intégrité de la clé étrangère organisateur.

### Added - Phase 1

- Projet Laravel 13.11.0 dans `backend/` (framework 13.44.1), créé dans le conteneur PHP.
- Sanctum 4.5.0 installé via `php artisan install:api`, trait `HasApiTokens` ajouté au modèle `User`.
- Routes versionnées `routes/api/v1.php` montées avec le préfixe `api/v1`.
- `config/cors.php` avec origine unique `FRONTEND_URL` et `supports_credentials => true`.
- Messages français dans `lang/fr/` et locales par défaut `fr` / `fr_FR`.
- Limiteurs `api` (60/min), `login` (5/min par e-mail + IP) et `registration` (10/heure par IP).
- Contrôleur de base `jsonApiError()` et rendu JSON:API des erreurs courantes (401, 403, 404, 422).
- Tests Phase 1 (`GET /up` → 200, route protégée sans `Accept` → 401 JSON).
- `backend/README.md` et `docs/phase1-commands.md`.
- Laravel Boost installé conformément à `backend/AGENTS.md`.

### Added - Mise à niveau de la chaîne d'outils

- Service Docker `node` (`node:26.13.1`) avec `./frontend` monté et port Vite 5173.

### Changed - Mise à niveau de la chaîne d'outils

- Node.js mis à niveau en v26.13.1 sur l'hôte (winget LTS) et dans Docker.
- Image PHP Docker figée sur 8.5.13 (au lieu de 8.4) ; Dockerfile simplifié pour les extensions natives de PHP 8.5.
- Image MySQL Docker figée sur 8.4 ; les versions PHP/Node/MySQL sont paramétrables via `.env.example`.
- `README.md` et `docs/phase0-commands.md` mis à jour avec les nouvelles versions et les commandes exécutées.

### Fixed

- Retrait de `--default-authentication-plugin=mysql_native_password`, non pris en charge par MySQL 8.4.
- Correction de la compilation de l'extension `dom` sous PHP 8.5 (désormais fournie par l'image officielle).

## [0.1.0] - 2026-11-29

### Added

- Phase 0 : structure du dépôt (`backend/`, `frontend/`, `docs/`, `docs/adr/`, `docker/php/`).
- `docker-compose.yml` avec les services `php` (PHP 8.4 + extensions Laravel), `mysql` (MySQL 8), `redis` et `mailpit`.
- `.env.example` avec les variables d'application, de base de données, Redis, mail et Sanctum.
- `.gitignore` couvrant `.env`, `vendor/`, `node_modules/`, `storage/logs/*`, `.phpunit.cache` et `playwright-report/`.
- `README.md` minimal et journal des commandes dans `docs/phase0-commands.md`.

- Smoke navigateur automatise Phase 9 (Playwright + Edge headless, SPA locale) : `/profil` non auth -> `/connexion` avec skeleton + message FR `connexionRequise` ; login admin -> `/profil` ; action protegee forcee 401 -> redirect `/connexion` + message FR `sessionExpiree` + UI auth nettoyee ; `/profil` garde apres 401/logout ; guard role (`/admin/acces`) : non-auth -> `/connexion`, participant refuse (redirige), admin autorise ; logout nettoie session/cache.

