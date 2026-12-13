# Phase 11 — Frontend : gestion des inscriptions et tableau de bord

## Date
- 2026-12-13

## Commandes exécutées

### Backend (Docker php)
- `docker compose exec -T -w /var/www php php -l app/Http/Controllers/Api/V1/MeEventController.php`
- `docker compose exec -T -w /var/www php php -l app/Http/Controllers/Api/V1/MeStatsController.php`
- `docker compose exec -T -w /var/www php php -l app/Http/Resources/Api/V1/EventResource.php`
- `docker compose exec -T -w /var/www php php -l routes/api/v1.php`
- `docker compose exec -T -w /var/www php php -l config/cors.php`
- `docker compose exec -T -w /var/www php php artisan config:clear`
- `docker compose exec -T -w /var/www php php artisan route:list --path=api/v1/me` (7 routes, dont `me/events`, `me/events/{event}`, `me/stats`)
- `docker compose exec -T -w /var/www php php artisan test --filter=MeDashboardApiTest` (PASS, 4 tests / 23 assertions)
- `docker compose exec -T -w /var/www php php artisan test` (PASS, 109 tests / 504 assertions, 510 s)

### Frontend (Docker node)
- `docker compose exec -T -w /app node npm run lint` (PASS)
- `docker compose exec -T -w /app node npm run build` (PASS, warning chunk > 500 kB uniquement)

### E2E Playwright (Edge headless, fr-FR, `http://localhost:5173`)
- `node %TEMP%\p10-playwright\smoke_p11_e2e.mjs`
- Résultat : `RESULT=PASS` (19/19 vérifications, événement `E2E Phase 11 728614`)

## Implémentation livrée (non commitée)

### Backend
- `GET /api/v1/me/events` (`MeEventController@index`) : événements de l'organisateur connecté, brouillons inclus, recherche `q`, filtre `status`, pagination.
- `GET /api/v1/me/events/{event}` (`MeEventController@show`) : détail propriétaire (brouillons inclus), 403 pour un autre utilisateur.
- `GET /api/v1/me/stats` (`MeStatsController`) : compteurs scopés à l'utilisateur connecté (`upcoming_events`, `registrations_this_month`, `average_fill_rate`, `my_upcoming_registrations`).
- `EventResource` expose `category_id` et `organizer_id`.
- `config/cors.php` expose `Content-Disposition` afin que le frontend récupère le nom réel du fichier CSV.
- Tests `tests/Feature/Api/V1/MeDashboardApiTest.php` : scope organisateur, brouillons, détail interdit (403), statistiques, 401 non authentifié.

### Frontend — primitives et client API
- `lib/api/http.js` : `getJson`, `requestJson` (CSRF + timeout 15 s), `requestBlob` (nom de fichier avec repli), erreurs JSON:API en français.
- `lib/api/events.js` : `eventsApi.mine/getMine/create/update/publish/cancel`, `categoriesApi`, `statsApi`.
- `lib/api/registrations.js` : `mine`, `forEvent`, `register`, `cancel`, `exportCsv`.
- `lib/format.js` : formats date FR, conversion `datetime-local`/ISO, taux de remplissage, `slugify`.
- Nouveaux composants UI locaux : `dialog`, `table`, `progress`, `select`, `textarea`, `toast` + `Pagination`.

### Frontend — pages
- `/mes-inscriptions` : liste paginée des inscriptions (statut, date, événement), lien détail, bouton « Annuler mon inscription » avec `Dialog` de confirmation et toast.
- `/tableau-de-bord` : cartes statistiques depuis `GET /api/v1/me/stats`, `Progress` pour le taux de remplissage, accès rapides adaptés au rôle.
- `/mes-evenements` : tableau des événements de l'organisateur, recherche debounce 300 ms, filtre statut, pagination, taux de remplissage, actions Modifier / Publier / Annuler / Voir les inscriptions (publication et annulation avec `Dialog` + toast).
- `/mes-evenements/nouveau` et `/mes-evenements/:id/modifier` : React Hook Form + Zod, `datetime-local` pour les dates, `Select` catégorie, validation `ends_at > starts_at` et date limite avant le début, aperçu du slug, erreurs serveur mappées par champ.
- `/mes-evenements/:id/participants` : tableau filtrable (recherche debounce 300 ms, statut), pagination, export CSV avec nom de fichier français.
- `/evenements/:slug` : modale de confirmation d'inscription (récapitulatif, conditions), toast succès/erreur, dialogue de confirmation d'annulation.
- Garde `RequirePermission` (`events.create`) : un participant qui ouvre `/mes-evenements` voit le refus FR et n'a pas accès au bouton « Créer un événement ».
- Navigation authentifiée : Tableau de bord, Mes inscriptions, Mes événements (si permission), profil/déconnexion.

## Preuves API
- `GET /api/v1/me/events?per_page=50` : 200, uniquement les événements de l'organisateur, brouillons inclus (`data[].attributes.status=draft`).
- `GET /api/v1/me/events/{id}` sur un brouillon : 200 pour le propriétaire, 403 pour un participant, 401 sans session.
- `GET /api/v1/me/stats` : 200, `data.type=stats`, compteurs scopés (vérifié par `MeDashboardApiTest::test_stats_are_scoped_to_the_authenticated_user`).
- `GET /api/v1/events/{id}/registrations/export` : 200, `Content-Disposition: attachment; filename=inscriptions-<slug>.csv`.
- `POST /api/v1/events/{id}/registrations` : 201 pendant le parcours E2E, puis annulation `DELETE /api/v1/registrations/{id}`.

## Preuves E2E (résumé)
- Vérifications : 19/19 PASS (`RESULT=PASS`), événement `E2E Phase 11 728614`.
- Création événement : validation `ends_at > starts_at`, validation date limite, aperçu du slug `/evenements/e2e-phase-11-728614`, toast « L'événement a été créé. », redirection `/mes-evenements`.
- Publication : `Dialog` de confirmation, toast « L'événement est maintenant publié. », badge « Publié » sans rechargement manuel.
- Inscription participant : modale avec récapitulatif + « Confirmer l'inscription », toast « Votre inscription a été confirmée. », places restantes mises à jour.
- Mes inscriptions : événement listé, annulation via `Dialog`, toast « Votre inscription a été annulée. », statut « déjà annulée ».
- Participants : tableau affichant le nom et l'e-mail du participant, recherche (nom) et état vide FR, export CSV téléchargé (`inscriptions-e2e-phase-11-728614.csv`).
- Refus participant : page « Vous n'avez pas accès à cette page. », aucun bouton de création.
- Aucune erreur réseau inattendue : seul le `401 GET /api/v1/me` initial (avant connexion) est observé.

## Statut DoD Phase 11
- Flux complet « créer → publier → s'inscrire → voir le participant → annuler » validé en E2E : OK.
- Tous les messages utilisateur en français : OK.
- Responsive : navigation en `flex-wrap`, tableaux `overflow-x-auto`, dialogues pleine largeur sur mobile (`sm:` pour les breakpoints).
- Lint/build/tests backend : OK.

## Fichiers principaux
- `backend/app/Http/Controllers/Api/V1/MeEventController.php`
- `backend/app/Http/Controllers/Api/V1/MeStatsController.php`
- `backend/app/Http/Resources/Api/V1/EventResource.php`
- `backend/config/cors.php`
- `backend/routes/api/v1.php`
- `backend/tests/Feature/Api/V1/MeDashboardApiTest.php`
- `frontend/src/router.jsx`
- `frontend/src/App.jsx`
- `frontend/src/lib/api/http.js`
- `frontend/src/lib/api/events.js`
- `frontend/src/lib/api/registrations.js`
- `frontend/src/lib/format.js`
- `frontend/src/lib/textes.js`
- `frontend/src/components/Pagination.jsx`
- `frontend/src/components/auth/RequirePermission.jsx`
- `frontend/src/components/ui/{dialog,table,progress,select,textarea,toast}.jsx`
- `frontend/src/pages/MesInscriptionsPage.jsx`
- `frontend/src/pages/DashboardPage.jsx`
- `frontend/src/pages/GestionEvenementsPage.jsx`
- `frontend/src/pages/FormulaireEvenementPage.jsx`
- `frontend/src/pages/ParticipantsPage.jsx`
- `frontend/src/pages/EventDetailPage.jsx`
- `frontend/src/components/layout/LayoutPublic.jsx`
