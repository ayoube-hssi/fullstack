# Phase 10 — Catalogue public + détail événement

## Date
- 2026-12-12

## Commandes exécutées

### Backend (Docker php)
- `docker compose exec -T -w /var/www php php -l app/Http/Controllers/Api/V1/CategoryController.php`
- `docker compose exec -T -w /var/www php php -l routes/api/v1.php`
- `docker compose exec -T -w /var/www php php -l app/Data/EventFilterData.php`
- `docker compose exec -T -w /var/www php php artisan optimize:clear`

### Frontend (Docker node)
- `docker compose exec -T -w /app node npm run lint` (PASS)
- `docker compose exec -T -w /app node npm run build` (PASS, warning chunk > 500 kB uniquement)

### Vérifications API
- `GET /api/v1/categories` -> 200, 6 catégories.
- `GET /api/v1/events?q=zzzz-inexistant-xyz&sort=starts_at&page[size]=9&include=category` -> 200, total 0 (filtre recherche effectif).
- `GET /api/v1/events?q=atelier&filter[available]=1&sort=starts_at&page[size]=9&include=category` -> 200, total 2.
- `GET /api/v1/events/atelier-photographie-argentique?include=category` -> 200, event id 8, remaining 14/capacity 20.

## Implémentation livrée (non commitée)
- `GET /api/v1/categories` public (CategoryController + route v1) pour le filtre catégorie.
- `EventFilterData`: prise en charge robuste du filtre recherche (`q`/`filter[q]`/`filter[search]`).
- Frontend catalogue `/evenements`:
  - TanStack Query clé `['events', 'list', filters]` (filtres dans la clé).
  - debounce recherche 300 ms avant mise à jour URL/query.
  - filtres catégorie/période/statut/disponibilité + tri.
  - pagination.
  - URL query params partageables (source de vérité).
  - états FR: skeleton, vide `Aucun événement ne correspond à votre recherche.`, erreur + `Réessayer`.
- Frontend détail `/evenements/:slug`:
  - infos complètes + cover signée + date FR.
  - CTA inscription conditionnel (authentifié, non complet, deadline non dépassée, non déjà inscrit).
  - optimistic UI sur places restantes (décrément) + rollback on error; invalidation queries.
  - titre page `{titre} | Gestion des événements`.
- `RegistrationResource` expose `event_id`/`user_id` (utile au front pour détecter l'inscription existante).
- Fix client API: pas de `Content-Type` forcé sur GET (évite préflight/hang navigateur observé); Content-Type JSON sur mutations seulement.
- `registrationsApi`: appels `fetch` same-origin credentials + CSRF explicite + timeout pour la mutation inscription/annulation (fiable en navigateur).

## Smoke Playwright (Edge headless, fr-FR, http://localhost:5173) — PASS
Script: `smoke_p10_e2e_final.mjs` (session Vite stable, sans redémarrage), event `atelier-photographie-argentique` (id 8), user `smoke.reset.p9@example.test`.

Résultat: `RESULT=PASS`

Preuve (résumé JSON):
- `STEP1_LIST`: `cards=11, hasPagination=true`
- `STEP2_DEBOUNCE_SEARCH`: `qDuring=null, qAfter="atelier"` (debounce 300 ms respecté)
- `STEP3_FILTERS_URL`: `q=atelier, period=upcoming, status=published, available=1, sort=-starts_at`
- `STEP4_EMPTY_STATE`: `hasEmptyFrench=true, cards=0` pour `q=zzzz-inexistant-xyz`
- `STEP5_SHAREABLE_URL`: URL `/evenements?period=upcoming&sort=-starts_at&page=1` recharge le catalogue (`cards=11`)
- `STEP6_DETAIL`: titre/date/lieu/capacité/date limite/description présents, titre page `Atelier photographie argentique | Gestion des événements`, API `GET /api/v1/events/atelier-photographie-argentique?include=organizer,category 200`
- `STEP7_UNAUTH_REDIRECT`: clic Connexion -> `/connexion` + message `Veuillez vous connecter pour accéder à cette page.`
- `STEP8_REGISTER`: `beforeRemaining=14, postStatus=201, afterRemaining=13, confirmedMsg=true, hasCancel=true` (API: `GET /me/registrations 200`, `POST /api/v1/events/8/registrations 201`)
- `STEP9_RELOAD`: `alreadyRegistered=true, hasCancel=true, remaining=13`

## Statut DoD Phase 10
- Implémentation: OK.
- Lint/build: OK.
- Smoke navigateur bout-en-bout (catalogue + détail + inscription): **PASS** sur session stable.

## Fichiers principaux
- `frontend/src/pages/EventsPage.jsx`
- `frontend/src/pages/EventDetailPage.jsx`
- `frontend/src/components/EventCard.jsx`
- `frontend/src/lib/api/events.js`
- `frontend/src/lib/api/registrations.js`
- `frontend/src/lib/api/client.js`
- `frontend/src/lib/textes.js`
- `frontend/src/router.jsx`
- `backend/routes/api/v1.php`
- `backend/app/Http/Controllers/Api/V1/CategoryController.php`
- `backend/app/Data/EventFilterData.php`
- `backend/app/Http/Resources/Api/V1/RegistrationResource.php`
