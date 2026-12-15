# Frontend — React (Vite)

SPA React 19 (JavaScript) pour la plateforme de gestion des événements.

## Stack

- React 19 + Vite 7
- React Router 7
- TanStack Query 5
- React Hook Form + Zod
- Tailwind CSS 4 + composants UI de style shadcn
- Axios (client API centralisé)

## Prérequis

- Node.js 22+ (le conteneur Docker utilise `node:26.13.1`)
- API backend lancée sur `http://localhost:8000`

## Démarrage (Docker)

Depuis la racine du dépôt :

```bash
docker compose up -d
docker compose exec node npm install
docker compose exec node npm run dev
```

Application : `http://localhost:5173`.

## Démarrage (local)

```bash
cd frontend
npm install
npm run dev
```

## Variables d'environnement

Copier `.env.example` vers `.env` si nécessaire :

| Variable | Valeur par défaut | Rôle |
|---|---|---|
| `VITE_API_BASE_URL` | `http://localhost:8000/api/v1` | Base URL de l'API |
| `VITE_APP_NAME` | `Gestion des événements` | Nom affiché |

En production (build), `VITE_API_BASE_URL` est injecté au moment du build (voir `docker/frontend/Dockerfile` et `docs/deployment.md`).

## Scripts

| Commande | Description |
|---|---|
| `npm run dev` | Serveur Vite (HMR) |
| `npm run build` | Build de production (`dist/`) |
| `npm run preview` | Prévisualisation du build |
| `npm run lint` | ESLint |

## Structure

```
src/
  components/   UI, layout, guards (RequireAuth/Guest/Role/Permission)
  lib/
    api/        client Axios, hooks auth, modules events/registrations/stats
    auth/       contexte session
    validators/ schémas Zod
    textes.js   libellés UI français
  pages/        pages (catalogue, détail, auth, dashboard, mes événements...)
  router.jsx    routes
```

## Notes

- Authentification SPA Sanctum : le client récupère le cookie CSRF (`/sanctum/csrf-cookie`) puis utilise les routes Fortify sous `/api/v1`.
- Les messages utilisateur sont en français ; les identifiants de code restent en anglais.
- Il n'y a pas de suite de tests frontend dédiée pour l'instant ; la CI exécute `npm run test --if-present`.
