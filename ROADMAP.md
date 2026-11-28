# ROADMAP — Gestion des événements et inscriptions

> **Projet :** Gestion des événements et inscriptions  
> **Description :** Plateforme permettant de créer des événements, de gérer les places disponibles et de suivre les inscriptions des participants.  
> **Stack :** Laravel 13 (API) · MySQL 8 · React 19 + TypeScript + Vite · shadcn/ui · Tailwind CSS 4  
> **Langue de l'interface :** français, textes écrits en dur (aucun système i18n)  
> **Version du document :** 1.0 — 28/11/2026  
> **Statut :** Proposition de feuille de route à valider avant le démarrage

---

## Sommaire

1. [Vision et périmètre](#1-vision-et-périmètre)
2. [Décisions d'architecture (ADR)](#2-décisions-darchitecture-adr)
3. [Stack et versions cibles](#3-stack-et-versions-cibles)
4. [Principes directeurs](#4-principes-directeurs)
5. [Arborescence cible du dépôt](#5-arborescence-cible-du-dépôt)
6. [Modèle de données relationnel](#6-modèle-de-données-relationnel)
7. [Contrat API](#7-contrat-api)
8. [Phases de réalisation](#8-phases-de-réalisation)
9. [Catalogue des textes figés en français](#9-catalogue-des-textes-figés-en-français)
10. [Stratégie de tests et qualité](#10-stratégie-de-tests-et-qualité)
11. [Risques et mitigations](#11-risques-et-mitigations)
12. [Planning indicatif](#12-planning-indicatif)
13. [Annexes et checklists](#13-annexes-et-checklists)

---

## 1. Vision et périmètre

### 1.1 Objectif général

Fournir une application web où :

- un **administrateur** gère les utilisateurs, les rôles et la modération ;
- un **organisateur** crée des événements, définit la capacité, publie, suit les inscriptions et exporte la liste des participants ;
- un **participant** consulte les événements publics, s'inscrit, annule et suit ses propres inscriptions.

Le cœur métier est la **garantie du nombre de places** : aucune inscription ne doit dépasser la capacité, y compris sous concurrence (plusieurs personnes inscrites en même temps).

### 1.2 Périmètre MVP (obligatoire)

| # | Fonctionnalité | Acteur |
|---|---|---|
| F1 | Inscription, connexion, déconnexion, mot de passe oublié | Tous |
| F2 | Vérification de l'adresse e-mail, politique de mot de passe | Tous |
| F3 | Création / modification / suppression logique / publication / annulation d'un événement | Organisateur, Admin |
| F4 | Listing public avec recherche, filtres (catégorie, date, statut, lieu) et pagination | Public |
| F5 | Fiche événement détaillée (dates, lieu, places restantes, deadline) | Public |
| F6 | Inscription à un événement avec contrôle de capacité atomique | Participant |
| F7 | Annulation d'inscription avec libération de place | Participant, Organisateur, Admin |
| F8 | Liste des inscriptions d'un événement + export CSV | Organisateur, Admin |
| F9 | Espace « Mes inscriptions » | Participant |
| F10 | Tableau de bord avec indicateurs (événements à venir, taux de remplissage) | Organisateur, Admin |
| F11 | Notifications e-mail (confirmation, annulation, rappel) | Tous |

### 1.3 Périmètre V2 (reporté après le MVP)

- Liste d'attente automatique avec promotion lors d'une annulation.
- Import/export CSV des événements.
- QR code de check-in le jour de l'événement.
- Paiement en ligne (n'est **pas** dans le MVP : pas de données bancaires stockées).
- Authentification sociale (Google) via Laravel Socialite.
- Historique d'audit complet (horodatage des modifications sensibles).

### 1.4 Hors périmètre

- Application mobile native (l'API sera simplement prête à la consommer).
- Multilingue / i18n : **interdit** dans cette version, tous les textes sont en français.

---

## 2. Décisions d'architecture (ADR)

| ADR | Décision | Justification | Alternative écartée |
|---|---|---|---|
| ADR-001 | Monorepo `backend/` (Laravel 13 API) + `frontend/` (React SPA Vite) | Répond explicitement au besoin « Laravel 13 API » ; séparation des déploiements et des responsabilités | Starter kit React/Inertia officiel (shadcn inclus) : plus rapide mais fournit des pages Inertia, pas un contrat API REST autonome |
| ADR-002 | Authentification **Sanctum SPA (cookies de session + CSRF)** pour le frontend first-party | Recommandation officielle Laravel : le jeton n'est pas exposé au JavaScript, protection CSRF intégrée | Bearer token en `localStorage` : vulnérable au XSS, réservé aux clients third-party/mobile |
| ADR-003 | **Fortify** pour les endpoints headless d'auth (inscription, login, reset, profil, 2FA) | Package officiel Laravel, évite de réécrire l'authentification ; préfixé sous `/api/v1` | Écriture manuelle des contrôleurs d'auth ; Breeze `api` stack (maintenu mais non recommandé en 13) |
| ADR-004 | Routes versionnées `routes/api/v1.php`, préfixe `api/v1` | Évolution sans casser le client | Routes plates dans `routes/api.php` |
| ADR-005 | Réponses via `JsonApiResource` natif de Laravel 13 | Normalisation incluse dans le framework (includes, champs partiels, liens) ; zéro package supplémentaire | Resources `JsonResource` maison (enveloppe personnalisée, plus de code) |
| ADR-006 | RBAC avec `spatie/laravel-permission` + Policies Laravel | Rôles `admin` / `organisateur` / `participant` ; les Policies restent la porte de sortie finale (autorisation par ressource) | Colonne `role` sur `users` + conditions dispersées dans les contrôleurs |
| ADR-007 | Contrôle de capacité en **transaction avec verrou ligne** (`lockForUpdate`) + contrainte d'unicité | Garantit l'absence de surréservation et de doublons | Comptage sans verrou (race condition) ; confiance dans le frontend |
| ADR-008 | Textes de l'interface **figés en français**, centralisés dans `src/lib/textes.ts` | Contrainte produit ; un seul endroit à corriger en cas de faute, pas de traduction dynamique | i18n (`vue-i18n`, `react-i18next`) — exclu |
| ADR-009 | Tests backend **Pest**, frontend **Vitest + Testing Library**, E2E **Playwright** | Écosystème cohérent et rapide | Tests manuels uniquement |

### 2.1 Précision sur l'authentification

Laravel 13 déconseille d'utiliser des **tokens personnels** pour authentifier son propre SPA. La configuration retenue est donc :

- `FRONTEND_URL=https://app.exemple.test`
- `APP_URL=https://api.exemple.test` (même domaine de premier niveau `exemple.test`)
- `config/sanctum.php` → `'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', 'app.exemple.test,localhost,127.0.0.1'))`
- `bootstrap/app.php` → `$middleware->statefulApi();`
- le SPA appelle `GET /sanctum/csrf-cookie` avant toute requête `POST/PUT/PATCH/DELETE`, puis envoie `Accept: application/json`, `X-Requested-With: XMLHttpRequest` et `X-XSRF-TOKEN` (géré automatiquement par Axios).

En local, `localhost:5173` (SPA) et `localhost:8000` (API) partagent le domaine `localhost` : le cookie fonctionne sans configuration supplémentaire.

Les tokens Sanctum (`createToken()`) restent disponibles **uniquement** pour une future application mobile ou un intégrateur externe, avec des *abilities* (`events:read`, `registrations:write`) et une expiration courte.

---

## 3. Stack et versions cibles

### 3.1 Backend (`backend/`)

| Composant | Version / choix | Rôle |
|---|---|---|
| PHP | 8.3 minimum (8.4 recommandé) | Laravel 13 exige PHP ≥ 8.3 |
| Laravel | `^13.0` | Framework, Eloquent, queues, mail, cache |
| MySQL | 8.0+ (`utf8mb4`, collation `utf8mb4_unicode_ci`) | Base relationnelle, transactions, verrous |
| Sanctum | installé par `php artisan install:api` | Auth SPA (cookies) + tokens |
| Fortify | `laravel/fortify` | Auth headless (inscription, login, reset, profil, 2FA) |
| spatie/laravel-permission | dernière version compatible 13 | Rôles et permissions |
| JSON:API Resources | natif Laravel 13 (`--json-api`) | Sérialisation des réponses |
| Pest + laravel/pint + Larastan | dev | Tests, formatage, analyse statique |
| Scribe (optionnel) | dev | Génération de documentation OpenAPI à partir des tests |

### 3.2 Frontend (`frontend/`)

| Composant | Version / choix | Rôle |
|---|---|---|
| React | 19 + TypeScript strict | UI |
| Vite | 6/7 | Build et serveur de dev |
| Tailwind CSS | 4 via `@tailwindcss/vite` | Styles |
| shadcn/ui | CLI `shadcn@latest`, style `new-york` | Composants accessibles (code source possédé) |
| React Router | mode `data` | Routage SPA et loaders/guards |
| TanStack Query | v5 | État serveur, cache, invalidation, retry |
| React Hook Form + Zod | — | Formulaires typés et validation client (mirrors des Form Requests) |
| Axios | instance unique | Client HTTP, intercepteurs CSRF/erreurs |
| Sonner | — | Notifications toast (remplace l'ancien `toast` shadcn) |
| Lucide React | — | Icônes (config shadcn `iconLibrary: lucide`) |
| Vitest + Testing Library + Playwright | dev | Tests unitaires, composants, E2E |

### 3.3 Outils communs

- Git + Conventional Commits (`feat:`, `fix:`, `docs:`, `test:`, `refactor:`, `chore:`).
- Docker (Laravel Sail ou `docker-compose.yml` maison) pour PHP, MySQL, Redis.
- GitHub Actions ou GitLab CI pour lint + tests + build.
- `.editorconfig`, Prettier (frontend), Pint (backend), ESLint.

---

## 4. Principes directeurs

### 4.1 SOLID appliqué concrètement

| Principe | Application dans le projet |
|---|---|
| **S** — Responsabilité unique | Un contrôleur ne fait que recevoir la requête et retourner une Resource ; la logique métier vit dans des **Actions** invokables (`CreateEvent`, `RegisterParticipant`, `CancelRegistration`). |
| **O** — Ouvert/fermé | Nouvelles règles de capacité ajoutées via une interface `CapacityStrategyInterface` (Capacité fixe aujourd'hui, liste d'attente demain) sans modifier `RegisterParticipant`. |
| **L** — Substitution de Liskov | Les repositories implémentent un contrat (`EventRepositoryInterface`) ; un mock respecte exactement le contrat dans les tests. |
| **I** — Séparation des interfaces | `FilterEventsQuery`, `ExportRegistrations`, `NotifyParticipant` : petites interfaces ciblées plutôt qu'un gros `EventService`. |
| **D** — Inversion des dépendances | Les Actions reçoivent leurs dépendances par injection dans le constructeur ; aucune instantiation `new ...` dans la logique métier ; liaison dans un service provider. |

### 4.2 Design patterns retenus

| Pattern | Où l'utiliser | Pourquoi |
|---|---|---|
| **Action / Command** | `app/Actions/Event/CreateEvent.php`, `app/Actions/Registration/RegisterParticipant.php` | Cas d'usage atomique, testable isolément |
| **Repository + Specification** | `EventRepositoryInterface` avec méthodes `search(EventFilterData $filter)` | Isole la logique de filtrage de Eloquent ; évite les contrôleurs gras |
| **DTO (readonly)** | `EventData`, `RegistrationData`, `EventFilterData` | Transport de données typé entre couches ; pas de tableau associatif « magic » |
| **Form Request** | `StoreEventRequest`, `UpdateEventRequest`, `RegisterRequest` | Validation centralisée, réutilisable API/tests, messages en français |
| **Policy** | `EventPolicy`, `RegistrationPolicy` | Autorisation par ressource, refus par défaut |
| **API Resource (JSON:API)** | `EventResource`, `RegistrationResource`, `UserResource` | Enveloppe standard, includes et champs partiels gratuits |
| **State machine** | `EventStatus` / `RegistrationStatus` (enums PHP) + `TransitionEventStatus` Action | Interdit les transitions illégales (ex. : publier un événement annulé) |
| **Observer / Events + Listeners** | `EventPublished`, `RegistrationConfirmed` → `SendConfirmationMail` | Effets de bord (e-mail, log) découplés de la transaction métier |
| **Job + Queue** | `SendRegistrationEmail`, `SendEventReminder`, `ReconcileCapacity` | Opérations longues hors du cycle requête/réponse |
| **Strategy** | `CapacityStrategyInterface` (`FixedCapacityStrategy`) | Évolution vers liste d'attente sans toucher au cas d'usage |
| **Factory / Seeders** | `EventFactory`, `RegistrationFactory`, `DatabaseSeeder` | Jeu de données réaliste pour la démo et les tests |
| **Facade (facade d'API client côté front)** | `src/lib/api/client.ts`, `eventsApi.ts`, `authApi.ts` | Un seul point pour les headers, erreurs et types |
| **Guard (front)** | `RequireAuth`, `RequireRole` dans React Router | Protection des routes côté client (jamais une sécurité, seulement de l'UX) |

> ⚠️ **Ne pas sur-ingénierer :** Eloquent est déjà un active record. Le Repository n'est introduit **que** pour la recherche/filtrage complexe. Pas de « service plein » qui ré-exporte simplement Eloquent.

### 4.3 Règles de sécurité (à respecter à chaque phase)

**Authentification / autorisation**

- [ ] Fortify + Sanctum uniquement ; aucune session artisanale.
- [ ] `auth:sanctum` sur **toutes** les routes non publiques ; `verified` pour les organisateurs.
- [ ] Policies partout, refus par défaut (`denyByDefault`). Un admin ne contourne pas une Policy : il a des droits explicites via Spatie.
- [ ] Rôles : `admin`, `organisateur`, `participant`. Permissions fines : `events.create`, `events.update`, `events.publish`, `events.delete`, `registrations.read`, `registrations.manage`, `users.manage`.
- [ ] 2FA obligatoire pour `admin` et recommandée pour `organisateur`.
- [ ] Throttling : 5 tentatives/minute par `email + IP` sur `/login` et `/forgot-password` ; 60 req/min sur l'API.
- [ ] Vérification e-mail (`MustVerifyEmail`) avant publication d'un événement.
- [ ] Tokens Sanctum avec *abilities* et expiration ; révocation possible ; aucun token dans `localStorage`.

**Validation et données**

- [ ] **Toute** entrée passe par un Form Request (`required`, `string`, `max`, `email`, `date`, `after:now`, `integer`, `min:1`, `exists`, `in`).
- [ ] `$fillable` explicite sur chaque modèle ; `$guarded = ['*']` par défaut ; jamais de `Model::create($request->all())`.
- [ ] Aucune requête SQL brute sans *bindings* ; `DB::raw()` interdit sauf revue.
- [ ] Champs de texte échappés côté React (par défaut) ; **jamais** `dangerouslySetInnerHTML`. Si une description enrichie est nécessaire : sanitiser côté serveur (HTMLPurifier) et CSP stricte.
- [ ] Upload (image de couverture) : `mimes:jpeg,png,webp`, `max:2048`, stockage hors `public`, URL signée, nom de fichier généré (`Str::uuid()`), jamais le nom d'origine.
- [ ] Pagination obligatoire avec `per_page` plafonné à 50 ; profondeur des `include` JSON:API limitée (`JsonApiResource::maxRelationshipDepth(2)`).

**Transport et environnement**

- [ ] HTTPS partout en production ; HSTS ; cookies `secure`, `httpOnly`, `sameSite=lax`.
- [ ] CORS : origines explicitement listées (`FRONTEND_URL`), jamais `*`.
- [ ] `PreventRequestForgery` (Laravel 13) actif + en-têtes `Origin`/`Referer` contrôlés pour les requêtes SPA.
- [ ] `.env` jamais versionné ; `.env.example` avec valeurs factices ; secrets via coffre/variables d'environnement en prod.
- [ ] `APP_DEBUG=false`, `APP_ENV=production` ; messages d'erreur génériques en production (pas de stack trace).
- [ ] Utilisateur MySQL de production avec les **droits minimum** (SELECT/INSERT/UPDATE/DELETE sur le schéma, pas de DROP).
- [ ] En-têtes de sécurité : `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, CSP.
- [ ] `composer audit` et `npm audit` dans la CI ; dépendances dev absentes en production (`--no-dev`).
- [ ] Journaux sans mot de passe, token, e-mail complet ou donnée sensitive ; Telescope/Pulse désactivés en prod ou protégés.

**Métier**

- [ ] capacité et date limite vérifiées **côté serveur**, jamais sur la foi du client ;
- [ ] une inscription = une transaction avec verrou ; unicité `(event_id, user_id)` en base ;
- [ ] annulation = changement de statut (jamais de `DELETE` physique) + libération de place ;
- [ ] export CSV échappé contre l'injection de formules (`=`, `+`, `-`, `@` préfixés par `'`).

### 4.4 Règle de langue : textes figés en français

- Aucune bibliothèque i18n, aucun fichier de traduction, aucune clé `t('...')`.
- Les libellés sont écrits **en dur** dans le JSX, mais centralisés dans `src/lib/textes.ts` sous forme de constantes nommées :

```ts
// src/lib/textes.ts — textes figés en français (aucun système de traduction)
export const TEXTES = {
  appNom: 'Gestion des événements',
  navEvenements: 'Événements',
  navMesInscriptions: 'Mes inscriptions',
  actionCreer: 'Créer un événement',
  actionInscrire: "S'inscrire",
  actionAnnuler: 'Annuler mon inscription',
  labelPlacesRestantes: 'Places disponibles',
  labelDateDebut: 'Date de début',
  labelLieu: 'Lieu',
  statutPublie: 'Publié',
  statutBrouillon: 'Brouillon',
  statutComplet: 'Complet',
  messageSuccesInscription: 'Votre inscription a été confirmée.',
  messageErreurCapacite: "Désolé, il n'y a plus de places disponibles.",
  messageErreurGenerique: "Une erreur est survenue. Veuillez réessayer.",
} as const;
```

- Les messages d'erreur API et messages de validation Laravel sont également en français (`lang/fr/` publié et configuré dans `config/app.php` → `'locale' => 'fr'`).
- Le code (variables, classes, colonnes DB, routes) reste **en anglais** : seule la couche visible par l'utilisateur est en français.

### 4.5 Documentation obligatoire

| Fichier | Contenu |
|---|---|
| `README.md` (racine) | Présentation, prérequis, démarrage en 3 commandes, commandes utiles, liens vers `docs/` |
| `backend/README.md` | Installation API, migrations, seeders, tests, variables d'environnement |
| `frontend/README.md` | Installation SPA, shadcn, scripts, structure |
| `docs/architecture.md` | ADR, couches, flux d'une requête, diagrammes (Mermaid) |
| `docs/database.md` | MCD, tables, index, règles de concurrence |
| `docs/api.md` | Contrat OpenAPI (Scribe), exemples de requêtes/réponses, codes d'erreur |
| `docs/security.md` | Checklist de sécurité, procédure de rotation des secrets |
| `docs/deployment.md` | Procédure de déploiement, backups, restauration, monitoring |
| `docs/adr/ADR-00x-*.md` | Une décision par fichier, avec contexte / décision / conséquences |
| `CHANGELOG.md` | Suivi des versions selon Keep a Changelog |

---

## 5. Arborescence cible du dépôt

```
Full Stack/
├── README.md
├── ROADMAP.md
├── CHANGELOG.md
├── docker-compose.yml               # PHP 8.4, MySQL 8, Redis, mailpit
├── .github/workflows/ci.yml
├── docs/
│   ├── architecture.md
│   ├── database.md
│   ├── api.md
│   ├── security.md
│   ├── deployment.md
│   └── adr/
├── backend/
│   ├── app/
│   │   ├── Actions/
│   │   │   ├── Event/
│   │   │   │   ├── CreateEvent.php
│   │   │   │   ├── UpdateEvent.php
│   │   │   │   ├── PublishEvent.php
│   │   │   │   ├── CancelEvent.php
│   │   │   │   └── TransitionEventStatus.php
│   │   │   └── Registration/
│   │   │       ├── RegisterParticipant.php
│   │   │       ├── CancelRegistration.php
│   │   │       └── ReconcileCapacity.php
│   │   ├── Data/                    # DTO readonly
│   │   ├── Enums/
│   │   │   ├── EventStatus.php
│   │   │   └── RegistrationStatus.php
│   │   ├── Events/                  # EventPublished, RegistrationConfirmed
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/
│   │   │   ├── Requests/Api/V1/
│   │   │   ├── Resources/Api/V1/
│   │   │   └── Middleware/
│   │   ├── Jobs/
│   │   ├── Listeners/
│   │   ├── Models/
│   │   ├── Notifications/
│   │   ├── Policies/
│   │   ├── Providers/
│   │   ├── Repositories/
│   │   │   └── Contracts/
│   │   └── Strategies/
│   │       └── Contracts/
│   ├── bootstrap/app.php            # statefulApi(), apiPrefix, exceptions JSON
│   ├── config/
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── lang/fr/                     # messages de validation en français
│   ├── routes/
│   │   ├── api/v1.php
│   │   └── web.php                  # minimal (redirection /up)
│   ├── storage/
│   └── tests/
│       ├── Feature/Api/V1/
│       └── Unit/Actions/
└── frontend/
    ├── src/
    │   ├── app/                     # routeur, providers, erreurs globales
    │   ├── components/
    │   │   ├── ui/                  # composants générés par shadcn
    │   │   ├── events/
    │   │   ├── registrations/
    │   │   └── layout/
    │   ├── hooks/
    │   ├── lib/
    │   │   ├── api/                 # client, authApi, eventsApi, registrationsApi
    │   │   ├── schemas/             # schémas Zod
    │   │   ├── textes.ts            # textes figés en français
    │   │   └── utils.ts
    │   ├── pages/
    │   ├── types/                   # types générés depuis l'API
    │   └── main.tsx
    ├── components.json
    ├── vite.config.ts
    └── e2e/                         # tests Playwright
```

---

## 6. Modèle de données relationnel

### 6.1 Modèle conceptuel (simplifié)

```
USER ──< REGISTRATION >── EVENT ──> CATEGORY
  │                                    │
  └──< MODEL_HAS_ROLES >── ROLE ──< ROLE_HAS_PERMISSIONS >── PERMISSION
```

- Un `user` peut organiser plusieurs `events` (`events.organizer_id`).
- Un `user` peut avoir plusieurs `registrations`, une par événement (unicité).
- Un `event` appartient à zéro ou une `category`.
- Les rôles/permissions suivent le schéma standard Spatie.

### 6.2 Tables métier

**`users`** (héritée de Laravel, étendue)

| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment |
| name | VARCHAR(255) | NOT NULL |
| email | VARCHAR(255) | UNIQUE, NOT NULL |
| email_verified_at | TIMESTAMP | NULL |
| password | VARCHAR(255) | NOT NULL (Hash::make / bcrypt-argon) |
| phone | VARCHAR(20) | NULL |
| statut | ENUM('actif','suspendu') | DEFAULT 'actif' |
| remember_token | VARCHAR(100) | NULL |
| created_at / updated_at | TIMESTAMP | |

**`categories`**

| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| nom | VARCHAR(100) | UNIQUE, NOT NULL |
| slug | VARCHAR(120) | UNIQUE, NOT NULL |
| description | TEXT | NULL |
| created_at / updated_at | TIMESTAMP | |

**`events`**

| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| slug | VARCHAR(180) | UNIQUE, NOT NULL |
| title | VARCHAR(180) | NOT NULL |
| description | TEXT | NOT NULL |
| starts_at | DATETIME | NOT NULL |
| ends_at | DATETIME | NOT NULL, > starts_at (validation + contrôle métier) |
| registration_deadline | DATETIME | NOT NULL, <= starts_at |
| location | VARCHAR(255) | NOT NULL |
| capacity | UNSIGNED INT | NOT NULL, >= 1 |
| reserved_count | UNSIGNED INT | NOT NULL, DEFAULT 0, <= capacity |
| status | ENUM('draft','published','cancelled','completed') | DEFAULT 'draft' |
| cover_path | VARCHAR(255) | NULL |
| organizer_id | BIGINT UNSIGNED | FK → users.id, RESTRICT |
| category_id | BIGINT UNSIGNED | FK → categories.id, SET NULL, NULLABLE |
| created_at / updated_at / deleted_at | TIMESTAMP | soft deletes |

**`registrations`**

| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| event_id | BIGINT UNSIGNED | FK → events.id, CASCADE, NOT NULL |
| user_id | BIGINT UNSIGNED | FK → users.id, CASCADE, NOT NULL |
| status | ENUM('confirmed','cancelled','waitlisted') | DEFAULT 'confirmed' |
| registered_at | TIMESTAMP | NOT NULL |
| cancelled_at | TIMESTAMP | NULL |
| cancellation_reason | VARCHAR(255) | NULL |
| checked_in_at | TIMESTAMP | NULL (prévu V2) |
| created_at / updated_at | TIMESTAMP | |
| **UNIQUE (event_id, user_id)** | | empêche le doublon ; réactivation sur nouvelle inscription |

**Tables de framework / packages** : `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `personal_access_tokens`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.

### 6.3 Index et contraintes d'intégrité

- `events` : `UNIQUE(slug)`, `INDEX(status, starts_at)`, `INDEX(organizer_id)`, `INDEX(category_id)`, `INDEX(registration_deadline)`.
- `registrations` : `UNIQUE(event_id, user_id)`, `INDEX(user_id, status)`, `INDEX(event_id, status)`.
- Clés étrangères obligatoires (`foreignId()->constrained()->cascadeOnDelete()` / `nullOnDelete()`).
- `capacity >= 1` et `reserved_count <= capacity` validés dans les Form Requests **et** dans l'Action (double barrière).
- `reserved_count` est une colonne dénormalisée : source de vérité = nombre de `registrations` à statut `confirmed`. Un job `ReconcileCapacity` (quotidien) vérifie et corrige l'écart.

### 6.4 Règles métier critiques

| Règle | Implémentation |
|---|---|
| R1 — ne pas dépasser la capacité | `DB::transaction()` + `$event->lockForUpdate()` + comptage + `reserved_count + 1` |
| R2 — pas de doublon | contrainte UNIQUE + réactivation d'une inscription annulée (statut → `confirmed`) |
| R3 — deadline respectée | `registration_deadline >= now()` vérifié côté serveur dans l'Action |
| R4 — seulement les événements publiés | `EventStatus::Published` requis pour `RegisterParticipant` |
| R5 — annulation libère une place | `CancelRegistration` décrémente `reserved_count` dans la même transaction |
| R6 — pas de suppression physique des inscriptions | soft status `cancelled`, jamais `delete()` |
| R7 — publications contrôlées | state machine : `draft → published → completed` ; `cancelled` terminal ; `published → draft` interdit |
| R8 — un événement passé ne peut plus être modifié | Policy `update()` refuse si `ends_at < now()` sauf admin |

---

## 7. Contrat API

### 7.1 Préfixe et format

- Base URL : `/api/v1`
- Format : **JSON:API** (`Content-Type: application/vnd.api+json`) via `JsonApiResource` natif de Laravel 13.
- Enveloppe : `data`, `included` (si `?include=`), `meta`, `links`, `errors`.
- IDs retournés sous forme de chaînes (conformité JSON:API).

```bash
php artisan make:resource EventResource --json-api
php artisan make:resource RegistrationResource --json-api
php artisan make:resource UserResource --json-api
```

```php
JsonApiResource::maxRelationshipDepth(2); // dans un service provider
```

### 7.2 Codes d'erreur standardisés

| Situation | Code HTTP | Format |
|---|---|---|
| Validation | 422 | `errors[]` avec `source.pointer`, `detail` en français |
| Non authentifié | 401 | `errors[0].detail = "Authentification requise."` |
| Non autorisé | 403 | `errors[0].detail = "Vous n'avez pas accès à cette ressource."` |
| Ressource absente | 404 | `errors[0].detail = "Événement introuvable."` |
| Conflit métier (capacité, doublon) | 409 | `errors[0].detail = "Il n'y a plus de places disponibles."` |
| Trop de requêtes | 429 | `Retry-After` |
| Erreur serveur | 500 | message générique, détail dans les logs uniquement |

### 7.3 Endpoints

| Méthode | Route | Rôle minimal | Description |
|---|---|---|---|
| GET | `/up` | public | Healthcheck |
| POST | `/api/v1/register` | public | Créer un compte (Fortify) |
| POST | `/api/v1/login` | public | Connexion (Fortify) |
| POST | `/api/v1/logout` | authentifié | Déconnexion |
| POST | `/api/v1/forgot-password` | public | Lien de réinitialisation |
| POST | `/api/v1/reset-password` | public | Nouveau mot de passe |
| GET | `/api/v1/me` | authentifié | Profil courant |
| PATCH | `/api/v1/me` | authentifié | Mise à jour du profil (Fortify) |
| PUT | `/api/v1/me/password` | authentifié | Changement de mot de passe (Fortify) |
| GET | `/api/v1/events` | public | Liste filtrée et paginée |
| GET | `/api/v1/events/{event:slug}` | public | Fiche événement |
| POST | `/api/v1/events` | organisateur | Créer un événement |
| PATCH | `/api/v1/events/{event}` | organisateur propriétaire / admin | Modifier |
| DELETE | `/api/v1/events/{event}` | organisateur propriétaire / admin | Suppression logique |
| POST | `/api/v1/events/{event}/publish` | organisateur propriétaire / admin | Publier |
| POST | `/api/v1/events/{event}/cancel` | organisateur propriétaire / admin | Annuler |
| GET | `/api/v1/events/{event}/registrations` | organisateur propriétaire / admin | Inscriptions de l'événement |
| GET | `/api/v1/events/{event}/registrations/export` | organisateur propriétaire / admin | Export CSV |
| POST | `/api/v1/events/{event}/registrations` | participant | S'inscrire |
| GET | `/api/v1/me/registrations` | authentifié | Mes inscriptions |
| GET | `/api/v1/me/stats` | authentifié | Indicateurs du tableau de bord |
| DELETE | `/api/v1/registrations/{registration}` | propriétaire / admin | Annuler une inscription |
| GET | `/api/v1/admin/users` | admin | Liste des utilisateurs |
| PATCH | `/api/v1/admin/users/{user}/role` | admin | Changer le rôle |

### 7.4 Filtres et pagination

`GET /api/v1/events?q=concert&category=musique&from=2026-12-01&to=2026-12-31&status=published&per_page=12&page=2&include=organizer,category&fields[events]=title,starts_at,location`

- `q` : recherche sur titre/description (index `FULLTEXT` possible en V2).
- `per_page` : 1–50, défaut 15.
- `include` : `organizer`, `category` (profondeur ≤ 2).
- Tri autorisé : `starts_at`, `created_at`, `title` (liste blanche, jamais de colonne arbitraire).

---

## 8. Phases de réalisation

> Chaque phase se termine par une **Definition of Done (DoD)**. Ne pas passer à la suivante tant que la DoD n'est pas validée.

---

### Phase 0 — Prérequis et environnement (½ jour)

**Objectif :** disposer d'un environnement reproductible.

**Étapes :**
1. Installer PHP 8.3+ (extensions `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd`), Composer 2, Node 22 LTS, MySQL 8, Git.
2. Créer le dépôt Git et la structure `backend/`, `frontend/`, `docs/`.
3. Écrire `docker-compose.yml` (services `php`, `mysql`, `redis`, `mailpit`) et `.env.example`.
4. Configurer `.gitignore` (`.env`, `vendor/`, `node_modules/`, `storage/logs/*`, `.phpunit.cache`, `playwright-report/`).
5. Créer `README.md` minimal et `CHANGELOG.md`.

**DoD :** `docker compose up -d` démarre ; `php -v`, `composer -V`, `node -v`, `mysql --version` renvoient les versions attendues ; `.env` n'est pas suivi par Git.

---

### Phase 1 — Initialisation du backend Laravel 13 API (1 jour)

**Objectif :** API vierge, versionnée, avec gestion d'erreurs JSON et Sanctum installé.

**Commandes :**
```bash
composer create-project laravel/laravel:^13.0 backend
cd backend
php artisan install:api                       # Sanctum + routes/api.php
php artisan key:generate
mkdir -p routes/api
mv routes/api.php routes/api/v1.php
```

**Étapes :**
1. Dans `bootstrap/app.php` : `->withRouting(api: __DIR__.'/../routes/api/v1.php', apiPrefix: 'api/v1', health: '/up')`.
2. Ajouter `$middleware->statefulApi();` et enregistrer les middlewares CORS (`config/cors.php` : `allowed_origins => [env('FRONTEND_URL')]`, `supports_credentials => true`).
3. Personnaliser `bootstrap/app.php` → `withExceptions()` : toutes les erreurs d'API retournent du JSON même sans en-tête `Accept` ; `redirectGuestsTo()` désactivé pour l'API (401 au lieu de redirection vers `/login`).
4. Configurer `config/app.php` : `'locale' => 'fr'`, `'faker_locale' => 'fr_FR'` ; publier `lang/fr`.
5. Ajouter les rate limiters dans `app/Providers/AppServiceProvider.php` : `api` (60/min), `login` (5/min par email+IP), `registration` (10/heure par IP).
6. Créer `app/Http/Controllers/Api/V1/Controller.php` (contrôleur de base, méthode `jsonApiError()`).
7. Écrire le premier test : `GET /up` → 200 et une route protégée sans auth → 401 JSON.

**DoD :** `php artisan test` vert ; `php artisan route:list` montre le préfixe `api/v1` ; une requête sans `Accept` reçoit bien du JSON.

---

### Phase 2 — Base de données et migrations (1½ jour)

**Objectif :** schéma relationnel complet, cohérent et reproduisible.

**Commandes :**
```bash
php artisan make:migration create_categories_table
php artisan make:migration add_fields_to_users_table
php artisan make:migration create_events_table
php artisan make:migration create_registrations_table
php artisan make:seeder DatabaseSeeder
php artisan make:factory EventFactory
php artisan make:factory RegistrationFactory
```

**Étapes :**
1. Écrire les migrations dans l'ordre : `users` (extension) → `categories` → `events` → `registrations` (voir §6).
2. Ajouter `foreignId()->constrained()` partout ; activer `PRAGMA foreign_keys`/`FOREIGN_KEY_CHECKS` par défaut sur MySQL 8.
3. Ajouter les index composite et UNIQUE décrits en §6.3.
4. Remplir `DatabaseSeeder` : 1 admin, 3 organisateurs, 30 participants, 5 catégories, 20 événements (dont complets, brouillons, annulés et passés), ~150 inscriptions.
5. Documenter le MCD dans `docs/database.md` (diagramme Mermaid).
6. Tester un rollback complet : `php artisan migrate:fresh --seed`.

**DoD :** `migrate:fresh --seed` fonctionne ; les contraintes d'unicité et de FK sont présentes (`SHOW CREATE TABLE`) ; le jeu de données couvre tous les états métier.

---

### Phase 3 — Socle métier : enums, DTO, Actions, Policies, Resources (2 jours)

**Objectif :** mise en place des couches et des patterns avant les endpoints.

**Étapes :**
1. Enums `EventStatus` et `RegistrationStatus` avec méthodes `transitionAllowedTo()`, `label()` (libellé français).
2. DTO readonly : `EventData::fromRequest(StoreEventRequest $request)`, `EventFilterData::fromRequest(Request $request)`.
3. Service provider de liaison : `EventRepositoryInterface → EloquentEventRepository`, `CapacityStrategyInterface → FixedCapacityStrategy`.
4. Actions invokables : `CreateEvent`, `UpdateEvent`, `PublishEvent`, `CancelEvent`, `TransitionEventStatus`, `RegisterParticipant`, `CancelRegistration`, `ReconcileCapacity`.
5. Policies : `EventPolicy` (view/update/delete/publish/manageRegistrations), `RegistrationPolicy` (view/cancel), `UserPolicy` (manage). Enregistrement dans `app/Providers/AuthServiceProvider.php` ; `$policies` avec refus par défaut.
6. Resources JSON:API et leurs relations (`EventResource`, `RegistrationResource`, `UserResource`).
7. Tests unitaires des Actions et de la state machine (aucun appel HTTP).

**DoD :** couverture unitaire ≥ 80 % sur `app/Actions` et `app/Enums` ; aucune logique métier dans un contrôleur ; Pint et Larastan passent sans erreur.

---

### Phase 4 — Authentification, rôles et permissions (1½ jour)

**Objectif :** auth complète fournie par les packages officiels, sécurisée et testée.

**Commandes :**
```bash
composer require laravel/fortify
php artisan fortify:install
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
```

**Étapes :**
1. `config/fortify.php` : `'prefix' => 'api/v1'`, activer `registration`, `resetPasswords`, `emailVerification`, `updateProfileInformation`, `updatePassword`, `twoFactorAuthentication`.
2. Ajuster `app/Actions/Fortify/CreateNewUser.php` : validation `name`, `email`, `password` (règles `Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()`), attribution du rôle `participant` par défaut.
3. Configurer les redirections Fortify vers `FRONTEND_URL` (utile pour les flux non-JSON).
4. Seeders `RoleAndPermissionSeeder` : rôles et permissions de §4.3 ; attribution à l'admin et aux organisateurs.
5. Middleware `EnsureUserHasRole` (alias `role:admin|organisateur`) pour les routes d'administration.
6. Implémenter `GET /me` et les routes d'admin (`/admin/users`, `PATCH /admin/users/{user}/role`).
7. Tests feature : inscription → e-mail vérifié → login → accès refusé sans rôle ; reset password ; throttle 5/min ; 2FA admin.

**DoD :** tous les flux d'auth passent en tests ; un participant ne peut pas accéder à `/admin/*` (403 JSON) ; les tokens/mots de passe n'apparaissent jamais dans les logs.

---

### Phase 5 — API des événements (2 jours)

**Objectif :** CRUD complet, publication et filtrage.

**Commandes :**
```bash
php artisan make:controller Api/V1/EventController --api
php artisan make:request Api/V1/StoreEventRequest
php artisan make:request Api/V1/UpdateEventRequest
php artisan make:request Api/V1/PublishEventRequest
```

**Étapes :**
1. `StoreEventRequest` : `title|required|max:180`, `description|required`, `starts_at|required|date|after:now`, `ends_at|required|date|after:starts_at`, `registration_deadline|required|date|before_or_equal:starts_at|after:now`, `location|required|max:255`, `capacity|required|integer|min:1|max:100000`, `category_id|nullable|exists:categories,id`, `cover|nullable|file|mimes:jpeg,png,webp|max:2048`.
2. `EventController` : `index()` délègue à `EventRepositoryInterface`, `show()` charge les relations, `store()` appelle `CreateEvent`, `update()`/`destroy()` appellent les Actions correspondantes, `publish()`/`cancel()` appellent la state machine.
3. Sérialisation via `EventResource::collection()` avec `meta.pagination` ; include `organizer` et `category` avec eager loading conditionnel (`$query->with([...])` dérivé de `?include=`).
4. Slug généré avec `Str::slug($title)` + suffixe unique ; regeneration à la modification du titre uniquement si brouillon.
5. Upload de couverture : `Storage::disk('private')->putFile('events', $file)` ; URL signée `Storage::temporaryUrl()` pour l'affichage.
6. Tests feature : création par organisateur, refus par participant, filtres, pagination, state machine (transitions illégales → 409), slug unique, validation 422 en français.

**DoD :** endpoints de §7.3 opérationnels ; documentation `docs/api.md` générée ; 100 % des réponses en JSON:API ; aucun `N+1` détecté (Laravel Debugbar en local ou test de requêtes).

---

### Phase 6 — Inscriptions et garantie des places (2 jours — phase critique)

**Objectif :** inscription/annulation sans surréservation, même en concurrence.

**Commandes :**
```bash
php artisan make:controller Api/V1/RegistrationController --api
php artisan make:request Api/V1/RegisterRequest
php artisan make:request Api/V1/CancelRegistrationRequest
```

**Étapes :**
1. `RegisterParticipant` Action :
   ```php
   return DB::transaction(function () use ($event, $user) {
       $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

       if ($locked->status !== EventStatus::Published) {
           throw new EventNotOpenForRegistration();
       }
       if ($locked->registration_deadline->isPast()) {
           throw new RegistrationDeadlinePassed();
       }

       $existing = Registration::where('event_id', $locked->id)
           ->where('user_id', $user->id)
           ->first();
       if ($existing && $existing->status === RegistrationStatus::Confirmed) {
           throw new AlreadyRegistered();
       }

       $confirmed = Registration::where('event_id', $locked->id)
           ->where('status', RegistrationStatus::Confirmed)
           ->count();
       if ($confirmed >= $locked->capacity) {
           throw new EventIsFull(); // 409
       }

       $registration = $existing
           ? tap($existing)->update(['status' => Confirmed, 'registered_at' => now(), 'cancelled_at' => null])
           : Registration::create([...]);

       $locked->increment('reserved_count');
       return $registration;
   }, 3); // 3 tentatives en cas de deadlock
   ```
2. `CancelRegistration` Action : transaction + verrou + décrément de `reserved_count` + `cancelled_at` + motif ; interdit si événement `completed` sauf admin.
3. `GET /events/{event}/registrations` avec filtres `status`, `q` et pagination (Policy `manageRegistrations`).
4. Export CSV streamé (`response()->streamDownload()`) avec échappement anti-injection de formule et en-têtes en français.
5. `GET /me/registrations` avec `include=event`.
6. Job `ReconcileCapacity` (planifié quotidiennement) : compare `reserved_count` et le nombre réel de `confirmed`, corrige et log l'écart.
7. Tests : inscription normale, doublon (409), événement complet (409), deadline dépassée (409), annulation puis réinscription, **test de concurrence** (plusieurs inscriptions simultanées sur capacité 1 → exactement 1 confirmée), annulation par non-propriétaire (403), export CSV.

**DoD :** le test de concurrence passe 20 fois de suite ; `reserved_count` reste cohérent dans tous les scénarios ; aucune surréservation possible ; la charge CPU reste acceptable (pas de boucle infinie de retry).

---

### Phase 7 — Notifications et asynchrone (1 jour)

**Objectif :** effets de bord non bloquants et fiables.

**Étapes :**
1. `RegistrationConfirmed` / `RegistrationCancelled` events + listeners qui dispatchent `SendRegistrationMail` (queue `mail`).
2. `SendEventReminder` : job planifié (J-1) via `Schedule` + `withoutOverlapping()`.
3. Mailpit en local ; SMTP ou service transactionnel en prod ; templates Markdown en français (`resources/views/vendor/notifications/...`).
4. `failed_jobs` monitoré ; retries (3 tentatives, backoff) et `forceDelete` manuel.
5. Tests : un événement déclenche bien le job ; le mail contient le titre et la date au format français ; aucun e-mail envoyé si la transaction d'inscription échoue (`afterCommit()`).

**DoD :** files d'attente actives en local et en prod ; aucun e-mail envoyé en cas d'échec métier ; `php artisan schedule:list` contient les rappels.

---

### Phase 8 — Socle frontend React + shadcn/ui (1½ jour)

**Objectif :** SPA typée, stylée avec shadcn, prête à consommer l'API.

**Commandes :**
```bash
npm create vite@latest frontend -- --template react-ts
cd frontend
npm install
npm install tailwindcss @tailwindcss/vite
npm install -D @types/node
npm install @tanstack/react-query react-router-dom axios \
            react-hook-form @hookform/resolvers zod sonner lucide-react date-fns
npx shadcn@latest init
npx shadcn@latest add button input label card form table dialog \
       dropdown-menu select badge alert avatar skeleton tabs separator \
       sheet popover calendar sonner sidebar
```

**Étapes :**
1. `src/index.css` = `@import "tailwindcss";` + thème shadcn (`@theme inline`, variables clair/sombre). Forcer `lang="fr"` sur `<html>` et `<html dir="ltr">`.
2. Alias `@/*` dans `tsconfig.json`, `tsconfig.app.json` et `vite.config.ts` ; `components.json` avec `"tailwind": { "config": "", "css": "src/index.css", "baseColor": "neutral", "cssVariables": true }`.
3. Strict TypeScript : `strict: true`, `noUncheckedIndexedAccess: true`, `exactOptionalPropertyTypes: true`.
4. Providers : `QueryClientProvider`, `Toaster` (sonner), `TooltipProvider`, gestionnaire d'erreurs global.
5. Client Axios unique (`src/lib/api/client.ts`) avec `withCredentials: true`, intercepteur CSRF (`GET /sanctum/csrf-cookie` puis lecture de `XSRF-TOKEN`), intercepteur d'erreurs qui mappe les `errors` JSON:API vers des messages français.
6. `src/lib/textes.ts` : tous les libellés visibles en français (voir §9).
7. Routeur React Router avec `ErrorBoundary`, layout public, layout authentifié, page 404 en français.
8. Types TypeScript générés à partir des Resources (`src/types/api.ts`), alignés avec `docs/api.md`.

**DoD :** `npm run build` et `npm run lint` sans erreur ; une page d'accueil en français s'affiche avec des composants shadcn ; le client peut appeler `GET /api/v1/events` et afficher les données de test.

---

### Phase 9 — Frontend : authentification et espace profil (1 jour)

**Objectif :** parcours d'auth complet, guards et profil.

**Étapes :**
1. Pages : `Connexion`, `Inscription`, `MotDePasseOublie`, `ReinitialisationMotDePasse`, `VerificationEmail`, `Profil`.
2. Schémas Zod miroirs des Form Requests (messages en français), intégrés à React Hook Form via `@hookform/resolvers/zod`.
3. `authApi.ts` : `register`, `login`, `logout`, `forgotPassword`, `resetPassword`, `me`, `updateProfile`.
4. Hooks TanStack Query : `useMe`, `useLogin`, `useLogout` avec invalidation du cache et redirection.
5. Guards `RequireAuth` et `RequireRole('admin'|'organisateur')` ; loading skeleton pendant la vérification de session (évite le flash de redirection).
6. Gestion 401 globale : tentative de rafraîchissement de session puis redirection vers `/connexion` avec message en français.
7. Tests : soumission invalide affiche les erreurs françaises ; guard redirige un invité ; déconnexion vide le cache.

**DoD :** parcours complet inscription → vérification → connexion → profil → déconnexion fonctionne de bout en bout ; aucun token n'est stocké dans le navigateur.

---

### Phase 10 — Frontend : catalogue et fiches événements (1½ jour)

**Objectif :** consultation, recherche, filtres et détails.

**Étapes :**
1. Page `Evenements` : `useQuery` avec clé `['events', filters]`, debounce 300 ms sur la recherche, filtres catégorie/période/statut, pagination (shadcn `Pagination` maison à partir de `Button`), tri.
2. Cartes événement (`Card`) : titre, date formatée `fr-FR` (`Intl.DateTimeFormat('fr-FR')`), lieu, catégorie, badge `Publié`/`Complet`, places restantes.
3. Page `DetailEvenement` : informations complètes, couverture via URL signée, bouton `S'inscrire` conditionné (authentifié, non complet, deadline non dépassée, pas déjà inscrit).
4. États UI explicites : skeleton au chargement, empty state (« Aucun événement ne correspond à votre recherche. »), erreur avec bouton « Réessayer ».
5. Mise à jour optimiste du compteur de places après inscription (avec rollback au retour d'erreur).
6. SEO de base : titre de page en français, meta description.

**DoD :** filtres et pagination fonctionnent avec l'URL (query params partageables) ; tous les états ont un text explicite en français ; pas de requête en cascade inutile (cache TanStack Query).

---

### Phase 11 — Frontend : gestion des inscriptions et tableau de bord (1½ jour)

**Objectif :** côté participant et côté organisateur.

**Étapes :**
1. Page `MesInscriptions` : liste avec statut, lien vers l'événement, bouton « Annuler mon inscription » avec `Dialog` de confirmation.
2. Modale d'inscription : récapitulatif, conditions, confirmation ; toast de succès/erreur (messages de §9).
3. Page `GestionEvenements` (organisateur) : tableau shadcn de ses événements, taux de remplissage (`Progress`), actions Modifier / Publier / Annuler / Voir les inscriptions.
4. Formulaire `FormulaireEvenement` (création/édition) : React Hook Form + Zod, `Calendar` + `Popover` pour les dates, `Select` pour la catégorie, validation `ends_at > starts_at`, aperçu du slug.
5. Page `Participants` : tableau filtrable, recherche, statut, bouton « Exporter CSV » (téléchargement du flux signé côté API).
6. Tableau de bord : cartes de statistiques (événements à venir, inscriptions du mois, taux moyen de remplissage) alimentées par `GET /api/v1/me/stats` (à implémenter en phase 5 avec un contrôleur dédié, toujours scopé à l'utilisateur connecté).
7. Tests composants et E2E Playwright : inscription, annulation, création d'événement,refus d'accès d'un participant aux pages organisateur.

**DoD :** flux complet « créer → publier → s'inscrire → voir le participant → annuler » validé en E2E ; tous les messages sont en français ; responsive mobile (breakpoints `sm`/`md`/`lg`).

---

### Phase 12 — Durcissement final et tests globaux (1 jour)

**Objectif :** livrer une application sûre et stable.

**Étapes :**
1. Revue de sécurité exhaustive contre la checklist §4.3 (checklist cochée dans `docs/security.md`).
2. `composer audit`, `npm audit`, mise à jour des dépendances mineures.
3. Tests de charge légers (ex. Apache Bench / k6) sur `POST /events/{id}/registrations` avec capacité 1 : vérifier qu'il n'y a jamais 2 inscriptions confirmées.
4. Vérification des en-têtes HTTP (`curl -I`) : HSTS, CSP, X-Frame-Options, nosniff.
5. Test de restauration : dump MySQL → restauration sur environnement de recette → `migrate` → cohérence des données.
6. Accessibilité : navigation clavier, `aria-label` sur les icônes, contraste des couleurs (axe Lighthouse ≥ 90).
7. Suppression des comptes de test et des données de démo en production.

**DoD :** aucune vulnérabilité critique/high dans les audits ; checklist de sécurité complète ; backup restauré avec succès ; Lighthouse accessibility ≥ 90.

---

### Phase 13 — Documentation et déploiement (1 jour)

**Objectif :** rendre le projet livrable et maintenable.

**Étapes :**
1. Finaliser tous les fichiers de `docs/` ; générer `docs/api.md` via Scribe ou export OpenAPI.
2. Écrire un `docs/adr/` avec une décision par fichier (format : Contexte / Décision / Conséquences / Alternatives).
3. Dockerfile multi-stage pour le backend (PHP-FPM + Nginx) et le frontend (build statique servi par Nginx/Caddy).
4. CI GitHub Actions : `composer install --no-dev` (prod) / avec dev (tests), `php artisan test`, `pint --test`, `larastan`, `npm ci`, `npm run lint`, `npm run test`, `npm run build`, `composer audit`, `npm audit`.
5. Variables d'environnement de production documentées dans `.env.example` et configurées dans le hébergeur (Forge/Cloud/VPS).
6. Procédure de déploiement sans interruption : `php artisan down --render=...` → `git pull` → `composer install --no-dev` → `migrate --force` → `npm run build` → `optimize` → `up`.
7. Monitoring : healthcheck `/up`, journalisation centralisée, alertes sur `failed_jobs` et 5xx.

**DoD :** un nouveau développeur peut installer le projet en suivant uniquement `README.md` ; la CI est verte ; un déploiement de test a été effectué et vérifié.

---

### Phase 14 — Recette et livraison (½ jour)

**Objectif :** valider avec le commanditaire.

**Étapes :**
1. Préparer un jeu de démonstration : 3 comptes (admin, organisateur, participant) + événements dans tous les états.
2. Script de recette : scénarios F1 → F11 (§1.2) avec captures d'écran et résultats attendus.
3. Présentation de l'architecture, des choix de sécurité et des limites connues (V2).
4. Remise des livrables : dépôt Git, documentation, accès recette, credentials de démo (à changer en prod).

**DoD :** tous les critères F1–F11 validés ; les réserves sont listées dans `CHANGELOG.md` / section « Limitations connues » du README.

---

## 9. Catalogue des textes figés en français

> Ces constantes sont à placer dans `src/lib/textes.ts`. Les messages Laravel équivalents vont dans `lang/fr/*.php`.

### Navigation et layout

| Clé | Texte |
|---|---|
| `appNom` | « Gestion des événements » |
| `navEvenements` | « Événements » |
| `navMesInscriptions` | « Mes inscriptions » |
| `navMesEvenements` | « Mes événements » |
| `navParticipants` | « Participants » |
| `navAdministration` | « Administration » |
| `navProfil` | « Mon profil » |
| `navDeconnexion` | « Se déconnecter » |

### Actions

| Clé | Texte |
|---|---|
| `actionConnexion` | « Se connecter » |
| `actionInscription` | « Créer un compte » |
| `actionCreer` | « Créer un événement » |
| `actionModifier` | « Modifier » |
| `actionSupprimer` | « Supprimer » |
| `actionPublier` | « Publier » |
| `actionAnnulerEvenement` | « Annuler l'événement » |
| `actionInscrire` | « S'inscrire » |
| `actionAnnulerInscription` | « Annuler mon inscription » |
| `actionExporter` | « Exporter la liste (CSV) » |
| `actionRechercher` | « Rechercher » |
| `actionReessayer` | « Réessayer » |
| `actionConfirmer` | « Confirmer » |
| `actionRetour` | « Retour » |

### Libellés et statuts

| Clé | Texte |
|---|---|
| `labelTitre` | « Titre » |
| `labelDescription` | « Description » |
| `labelDateDebut` | « Date de début » |
| `labelDateFin` | « Date de fin » |
| `labelDateLimite` | « Date limite d'inscription » |
| `labelLieu` | « Lieu » |
| `labelCapacite` | « Nombre de places » |
| `labelCategorie` | « Catégorie » |
| `labelPlacesRestantes` | « Places disponibles » |
| `labelOrganisateur` | « Organisateur » |
| `statutBrouillon` | « Brouillon » |
| `statutPublie` | « Publié » |
| `statutAnnule` | « Annulé » |
| `statutTermine` | « Terminé » |
| `statutComplet` | « Complet » |
| `statutInscriptionConfirmee` | « Inscription confirmée » |
| `statutInscriptionAnnulee` | « Inscription annulée » |

### Messages

| Clé | Texte |
|---|---|
| `messageSuccesInscription` | « Votre inscription a été confirmée. » |
| `messageSuccesAnnulation` | « Votre inscription a été annulée. » |
| `messageSuccesCreation` | « L'événement a été créé. » |
| `messageSuccesPublication` | « L'événement est maintenant publié. » |
| `messageErreurCapacite` | « Désolé, il n'y a plus de places disponibles. » |
| `messageErreurDoublon` | « Vous êtes déjà inscrit à cet événement. » |
| `messageErreurDelai` | « La date limite d'inscription est dépassée. » |
| `messageErreurAcces` | « Vous n'avez pas accès à cette page. » |
| `messageErreurGenerique` | « Une erreur est survenue. Veuillez réessayer. » |
| `messageVideEvenements` | « Aucun événement ne correspond à votre recherche. » |
| `messageVideInscriptions` | « Vous n'avez aucune inscription pour le moment. » |
| `confirmationAnnulation` | « Êtes-vous sûr de vouloir annuler votre inscription ? » |

### validation côté client (Zod, messages identiques aux Form Requests)

- « Le titre est obligatoire. »
- « Le titre ne doit pas dépasser 180 caractères. »
- « La date de fin doit être postérieure à la date de début. »
- « La date limite doit être antérieure au début de l'événement. »
- « Le nombre de places doit être au moins égal à 1. »
- « Adresse e-mail invalide. »
- « Le mot de passe doit contenir au moins 12 caractères, une majuscule, une minuscule, un chiffre et un symbole. »

---

## 10. Stratégie de tests et qualité

### 10.1 Backend (Pest)

| Type | Cible | Exemples |
|---|---|---|
| Unit | Actions, Enums, DTO, Strategies | transitions illégales, calcul du remplissage |
| Feature | Endpoints API | auth, CRUD, RBAC, validation, 409 capacité, 401/403 |
| Concurrence | `RegisterParticipant` | N requêtes simultanées sur capacité 1 → 1 seul `confirmed` |
| Intégration | Jobs/Mails | e-mail après transaction commitée, retry |
| Sécurité | Policies, throttle, CORS | 403 par défaut, 429 après 5 login ratés |

```bash
php artisan test --coverage
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=8 app
composer audit
```

### 10.2 Frontend (Vitest + Testing Library + Playwright)

- Unit : hooks, formatage de dates `fr-FR`, mapping des erreurs API.
- Composants : rendu des cartes, états vides, validation Zod.
- E2E (Playwright) :
  1. Visiteur → liste → fiche → inscription redirigée vers connexion ;
  2. Participant → connexion → inscription → « Mes inscriptions » → annulation ;
  3. Organisateur → création → publication → voir participants → export CSV ;
  4. Participant tentant d'accéder à `/administration` → message « Vous n'avez pas accès à cette page. »

```bash
npm run test
npm run lint
npm run build
npx playwright test
```

### 10.3 Qualité transversale

- Couverture cible : backend ≥ 80 %, frontend ≥ 70 % sur la logique (pas sur le code généré shadcn).
- Aucun `any` TypeScript hors code généré ; ESLint `strict` + `react-hooks` + `jsx-a11y`.
- Pint et Prettier exécutés en pré-commit (Husky + lint-staged) et en CI.

---

## 11. Risques et mitigations

| Risque | Impact | Mitigation |
|---|---|---|
| Surréservation sous concurrence | Élevé | Transaction + `lockForUpdate` + UNIQUE + test de concurrence répété |
| `reserved_count` désynchronisé | Moyen | Job de réconciliation quotidien + alertes sur écart |
| XSS via description ou nom d'événement | Élevé | React échappe par défaut ; pas de `dangerouslySetInnerHTML` ; CSP ; validation/sanitisation serveur |
| Vol de session/token | Élevé | Cookies httpOnly + Secure + SameSite ; pas de token en localStorage ; 2FA admin |
| Fuite de données d'autres organisateurs | Élevé | Policies systématiques, requêtes toujours scopées à `organizer_id` quand pertinent, tests de violation |
| N+1 sur la liste des événements | Moyen | Eager loading piloté par `?include=`, test de nombre de requêtes |
| Deadlocks MySQL sous forte charge | Moyen | Ordre constant des verrous, retry `DB::transaction(..., 3)`, index adaptés |
| Dépendance non maintenue | Moyen | `composer audit` / `npm audit` en CI, versions pinning, revue trimestrielle |
| Envoi d'e-mail après échec d'inscription | Moyen | `event(new ...)->afterCommit()` |
| Textes français oubliés en anglais | Faible | Revue UI systématique + `TEXTES` centralisé + checklist de recette |
| Dépassement du périmètre (paiement, liste d'attente) | Moyen | Clairement renvoyé en V2 dans ce document et validé avec le commanditaire |

---

## 12. Planning indicatif

| Phase | Durée | Cumul |
|---|---|---|
| 0 — Prérequis | 0,5 j | 0,5 j |
| 1 — Backend API socle | 1 j | 1,5 j |
| 2 — Base de données | 1,5 j | 3 j |
| 3 — Socle métier | 2 j | 5 j |
| 4 — Auth & rôles | 1,5 j | 6,5 j |
| 5 — API événements | 2 j | 8,5 j |
| 6 — Inscriptions (critique) | 2 j | 10,5 j |
| 7 — Notifications | 1 j | 11,5 j |
| 8 — Frontend socle | 1,5 j | 13 j |
| 9 — Frontend auth | 1 j | 14 j |
| 10 — Frontend événements | 1,5 j | 15,5 j |
| 11 — Frontend inscriptions | 1,5 j | 17 j |
| 12 — Durcissement & tests | 1 j | 18 j |
| 13 — Docs & déploiement | 1 j | 19 j |
| 14 — Recette | 0,5 j | 19,5 j |

> ≈ **4 semaines** à temps plein, ou **8–10 semaines** à temps partiel (projet de licence). Prévoir une marge de 15–20 % pour la recette et les corrections.

---

## 13. Annexes et checklists

### 13.1 Commandes utiles (mémo)

```bash
# Backend
composer create-project laravel/laravel:^13.0 backend
php artisan install:api
php artisan fortify:install
php artisan make:migration create_events_table
php artisan make:model Event -m -f -s
php artisan make:policy EventPolicy --model=Event
php artisan make:request Api/V1/StoreEventRequest
php artisan make:resource EventResource --json-api
php artisan make:action RegisterParticipant   # via stub personnalisé
php artisan migrate:fresh --seed
php artisan test --coverage
php artisan queue:work --tries=3 --backoff=10
php artisan schedule:work

# Frontend
npm create vite@latest frontend -- --template react-ts
npx shadcn@latest add button card dialog form table sonner
npm run dev
npm run build
npx playwright test
```

### 13.2 Variables d'environnement (extrait)

```dotenv
# backend/.env
APP_NAME="Gestion des événements"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=fr
FRONTEND_URL=http://localhost:5173

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=evenements
DB_USERNAME=evenements_user
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1,app.exemple.test
SESSION_DOMAIN=localhost
SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
MAIL_MAILER=log   # mailpit en local, SMTP en prod
```

### 13.3 Checklist de revue avant chaque merge

- [ ] Le texte visible est en **français** (aucun « Submit », « Cancel » ou « Save » résiduel).
- [ ] Validation côté serveur via Form Request, messages en français.
- [ ] Autorisation via Policy (pas de vérification `if ($user->is_admin)` dans le contrôleur).
- [ ] Logique métier dans une Action, pas dans le contrôleur ni le composant.
- [ ] Transaction + verrou pour toute modification de capacité.
- [ ] Aucun secret, token ou donnée personnelle dans les logs.
- [ ] Tests ajoutés/mis à jour (unit + feature ou composant).
- [ ] Pint / ESLint / Prettier exécutés.
- [ ] Documentation mise à jour si le contrat API ou le schéma change.
- [ ] Migration réversible ou accompagnée d'une procédure de rollback documentée.

### 13.4 Checklist finale de livraison

- [ ] F1 → F11 validées (§1.2).
- [ ] `composer audit` et `npm audit` sans vulnérabilité critique.
- [ ] `docs/security.md` entièrement coché.
- [ ] Backup MySQL restauré avec succès en recette.
- [ ] CI verte sur la branche principale.
- [ ] Comptes de démo créés et **mots de passe changés** avant mise en production.
- [ ] Limitations connues documentées (liste d'attente, paiement, check-in QR → V2).

---

**Fin du ROADMAP.md** — À valider avec le commanditaire avant de démarrer la Phase 0. Toute décision divergente doit être enregistrée comme un nouvel ADR dans `docs/adr/`.
