# Phase 8 - Journal des commandes executees

**Date :** 2026-12-07  
**Branche :** `hssi`  
**Repertoire de travail :** `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack`  
**Shell :** PowerShell (Windows), commandes frontend executees dans le conteneur Docker `node`  
**Objectif (ROADMAP, Phase 8) :** poser le socle frontend React (JavaScript, Vite), consommer l'API `GET /api/v1/events`, et valider `lint` + `build`.

> Ce fichier liste les commandes executees/validees pendant la Phase 8. Aucun commit ni push n'a ete effectue.
> Rappel (a faire a chaque phase) : mettre a jour `CHANGELOG.md` et ajouter `docs/phaseN-commands.md` avant de considerer la phase terminee.

---

## 1. Commandes executees

### 1. Verification de l'environnement

```bash
docker compose ps --status running
docker compose exec -T -w /app node node -v
docker compose exec -T -w /app node npm -v
```

**Description :** verifie que les conteneurs tournent et confirme la version Node/npm du conteneur frontend.  
**Resultat :** conteneurs `events-php/node/mysql/redis/mailpit` actifs ; `node v26.13.1`, `npm 11.20.0`.

### 2. Installation des dependances frontend

```bash
docker compose exec -T -w /app node npm install
```

**Description :** installe les dependances du scaffold Vite/React + TanStack Query + Axios + Router + shadcn/ui (Tailwind v4).  
**Resultat :** `node_modules/` present (installation validee dans le conteneur node).

### 3. Implementation (resume)

- Scaffold React JavaScript (Vite) dans `frontend/` : `vite.config.js` (alias `@`), `jsconfig.json`, `components.json` (`tsx: false`), ESLint, `index.html` en francais.
- Client API Axios : `src/lib/api/client.js` (`withCredentials`, CSRF `/sanctum/csrf-cookie` + `XSRF-TOKEN`, mapping erreurs JSON:API en francais).
- API events : `src/lib/api/events.js` (`list`, `getBySlug`) sur `/api/v1/events`.
- Etat serveur : TanStack Query (`QueryClientProvider`) dans `src/App.jsx`.
- Routeur : React Router + `ErrorBoundary` (`ErrorPage.jsx`) + page 404 francaise (`NotFoundPage.jsx`) + layout public.
- UI FR : `src/lib/textes.js`, composants shadcn-style (`button`, `card`, `badge`, `input`, `label`, `skeleton`), `EventCard` (+ skeleton/empty/error), pages `HomePage` / `EventsPage` / stubs auth.
- `HomePage` / `EventsPage` appellent `GET /api/v1/events` et affichent les donnees (chargement/vide/erreur).

### 4. Lint

```bash
docker compose exec -T -w /app node npm run lint
```

**Description :** execute ESLint sur le frontend JS.  
**Resultat :** `PASS` (aucune erreur).

### 5. Build

```bash
docker compose exec -T -w /app node npm run build
```

**Description :** build de production Vite.  
**Resultat :** `PASS` (`vite v7.3.8`, `1811 modules transformed`, build termine).

### 6. Verification appel API `GET /api/v1/events` (preuve)

```bash
# demarrage temporaire du serveur API dans le conteneur php (session de validation)
docker compose exec -T -w /var/www php php artisan serve --host=0.0.0.0 --port=8000

# preuve d'appel JSON:API depuis le conteneur node
docker compose exec -T -w /app node node -e "fetch('http://events-php:8000/api/v1/events?page%5Bsize%5D=1',{headers:{Accept:'application/vnd.api+json'}}).then(r=>r.text()).then(t=>console.log(t.slice(0,450))).catch(e=>console.error(String(e)))"
```

**Description :** prouve que l'API events repond en JSON:API et que le contrat consomme par le frontend est joignable.  
**Resultat observe (extrait) :** `{"data":[{"type":"events","id":"9","attributes":{"slug":"nuit-de-la-lecture","title":"Nuit de la lecture",...}} ...]}`.

## 2. Fichiers principaux (Phase 8)

- `frontend/package.json`, `frontend/vite.config.js`, `frontend/jsconfig.json`, `frontend/components.json`, `frontend/eslint.config.js`
- `frontend/src/lib/api/client.js`, `frontend/src/lib/api/events.js`, `frontend/src/lib/api/auth.js`
- `frontend/src/lib/textes.js`, `frontend/src/lib/utils.js`
- `frontend/src/App.jsx`, `frontend/src/main.jsx`, `frontend/src/router.jsx`
- `frontend/src/components/*`, `frontend/src/pages/*`
- `ROADMAP.md` (section Phase 8 adaptee JS)

## 3. Resultat Phase 8

- Socle frontend React JS + Vite : **OK**.
- Tailwind v4 + composants shadcn-style + textes FR : **OK**.
- TanStack Query + Axios (CSRF Sanctum) + Router + ErrorBoundary/404 FR : **OK**.
- Client capable d'appeler/afficher `GET /api/v1/events` : **OK (preuve API + page Home/Events)**.
- `npm run lint` / `npm run build` : **OK**.
- Aucun commit / aucun push.
