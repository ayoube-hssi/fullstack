# Architecture — Gestion des événements

## 1. Vue d'ensemble

Le projet est un monorepo contenant une API Laravel (backend) et une SPA React (frontend). L'API est la source de vérité métier ; le frontend consomme l'API en JSON:API.

```
Full Stack/
├── backend/                 # Laravel 13 — API REST v1
├── frontend/                # React 19 + Vite — SPA
├── docker/                  # Dockerfiles (dev/prod) et config Nginx
├── docs/                    # Documentation, ADR, exports OpenAPI/Postman
├── .github/workflows/ci.yml # CI GitHub Actions
├── docker-compose.yml       # Stack de développement
└── docker-compose.prod.yml  # Stack de type production
```

## 2. Backend (Laravel)

### Couches

| Couche | Rôle | Emplacement |
|---|---|---|
| Routes | Contrat HTTP, préfixe `/api/v1`, middlewares | `backend/routes/api/v1.php` |
| Controllers | Orchestration HTTP (validation, autorisation, ressource) | `backend/app/Http/Controllers/Api/V1/` |
| Form Requests | Validation des entrées | `backend/app/Http/Requests/Api/V1/` |
| Policies | Autorisation (refus par défaut) | `backend/app/Policies/` |
| Actions | Cas d'usage métier transactionnels | `backend/app/Actions/` |
| Repositories | Requêtes de lecture/filtrage | `backend/app/Repositories/` |
| Models | Eloquent, relations, casts | `backend/app/Models/` |
| Resources | Sérialisation JSON:API | `backend/app/Http/Resources/` |
| Jobs/Events | Notifications asynchrones (mail) | `backend/app/Jobs/`, `app/Events/`, `app/Listeners/` |

### Flux d'une requête

1. Nginx (prod) ou `php artisan serve` (dev) reçoit la requête.
2. Middleware global : en-têtes de sécurité, API stateful Sanctum, throttling.
3. Route `api/v1` → contrôleur.
4. Le contrôleur valide (Form Request), autorise (Policy), délègue à une Action/Repository.
5. L'Action encapsule la transaction métier (ex. inscription avec verrou ligne).
6. La réponse est sérialisée via `JsonResource` au format JSON:API.

### Authentification & autorisation

- **Fortify** (headless) : login, inscription, reset mot de passe, vérification e-mail, 2FA.
- **Sanctum** : mode SPA (cookies de session + CSRF) pour le frontend ; PAT Bearer possible.
- **Spatie Permission** : rôles `admin`, `organisateur`, `participant` et permissions fines.
- **Policies** : vérification de propriété ; admin sans bypass implicite.

Voir ADR-002, ADR-003, ADR-006.

### Modèle de données

Entités principales : `users`, `categories`, `events`, `registrations`, tables Spatie (`roles`, `permissions`, pivots) et tables système Laravel (sessions, jobs, personal_access_tokens).

Règles critiques :
- capacité événement contrôlée atomiquement (`lockForUpdate` + transaction) ;
- unicité `(event_id, user_id)` sur `registrations` ;
- annulation = statut `cancelled` (pas de suppression physique) ;
- `reserved_count` dénormalisé, réconciliable par commande planifiée.

Voir `docs/database.md`.

## 3. Frontend (React)

### Structure

```
frontend/src/
├── components/   # UI (shadcn-style), layout, guards auth
├── lib/          # client API, hooks auth, formatters, textes FR
├── pages/        # pages route-level
├── App.jsx
├── main.jsx
└── router.jsx
```

### Principes

- **React Router** pour le routage SPA.
- **TanStack Query** pour le cache serveur (clé par ressource/filtres).
- **React Hook Form + Zod** pour la validation formulaires (messages FR).
- **Axios** centralisé (`withCredentials`, CSRF Sanctum, mapping erreurs JSON:API).
- Guards : `RequireAuth`, `RequireGuest`, `RequireRole`/`RequirePermission`.

### Intégration API

- Base URL : `VITE_API_BASE_URL` (dev : `http://localhost:8000/api/v1`).
- Auth SPA : `GET /sanctum/csrf-cookie` puis POST Fortify, cookie session ensuite.
- Erreurs normalisées en français via `lib/api/errors.js`.

## 4. Infrastructure

### Développement (docker-compose.yml)

| Service | Image | Rôle |
|---|---|---|
| php | `php:8.5.13-fpm` (build local) | Laravel API / artisan |
| node | `node:26.13.1` | Vite dev server |
| mysql | `mysql:8.4` | Base de données |
| redis | `redis:7-alpine` | Cache/queue (disponible) |
| mailpit | `axllent/mailpit` | SMTP local + UI |

### Production (docker-compose.prod.yml)

| Service | Rôle |
|---|---|
| php | PHP-FPM (composer --no-dev, opcache) |
| nginx | Sert `/public` et proxy PHP-FPM |
| frontend | Build Vite statique servi par Nginx |
| mysql | MySQL 8.4 persistant |
| redis | Redis persistant |

## 5. CI

GitHub Actions (`.github/workflows/ci.yml`) :
- **Backend** : `composer install`, `composer audit`, `pint --test`, `phpstan analyse`, `php artisan test`.
- **Frontend** : `npm ci`, `npm audit --audit-level=high`, `npm run lint`, `npm run test --if-present`, `npm run build`.
- **Prod** : `composer install --no-dev` + vérification absence d'outils dev.

## 6. Décisions d'architecture

Les décisions structurantes sont consignées dans `docs/adr/` (ADR-001 à ADR-009).
