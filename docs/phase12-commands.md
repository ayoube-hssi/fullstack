# Phase 12 — Commandes et preuves

Date : 2026-12-14  
Objectif : durcissement final, audits, en-têtes, charge, restauration et accessibilité.

Toutes les commandes sont lancées depuis `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack` (PowerShell), sauf mention contraire.

---

## 1. Audits et mise à jour des dépendances

```powershell
docker compose exec -T -w /var/www php composer update --with-all-dependencies
docker compose exec -T -w /var/www php composer audit --format=plain
docker compose exec -T -w /var/www php composer outdated --direct --minor-only
cd frontend
npm update
npm audit --audit-level=low
npm ls --depth=0
cd ..
```

Résultats :

```text
No security vulnerability advisories found.
All your direct dependencies are up to date
found 0 vulnerabilities
```

Versions backend après mise à jour :

```text
laravel/framework         13.46.0
laravel/fortify           1.45.0
laravel/sanctum           4.5.0
spatie/laravel-permission 8.6.1
larastan/larastan         3.16.0
laravel/boost             2.11.1
phpunit/phpunit           12.5.48
```

Versions frontend notables : React 19.3.1, Vite 7.3.8, TanStack Query 5.108.7, ESLint 9.39.5, axios 1.22.0.

> Le réseau DNS du conteneur Node ne résout pas `registry.npmjs.org` (`getaddrinfo EAI_AGAIN`) ; `npm update` et `npm audit` ont donc été exécutés sur l'hôte (Node 26.13.1), qui a accès au registre. Le montage Windows → Linux partageant `node_modules`, les binaires natifs Linux manquants ont été réinstallés pour relancer Vite dans le conteneur.

---

## 2. En-têtes HTTP et durcissement PHP

Fichiers ajoutés/modifiés :

- `backend/config/security.php` — HSTS et origines `connect-src`.
- `backend/app/Http/Middleware/AddSecurityHeaders.php` — en-têtes globaux.
- `backend/bootstrap/app.php` — enregistrement global du middleware.
- `docker/php/Dockerfile` — `expose_php=Off`.
- `backend/config/sanctum.php` — expiration PAT 1440 min.
- `backend/.env.example`, `backend/.env.production.example` — variables de production.
- `backend/tests/Feature/SecurityHeadersTest.php` — test de régression.

```powershell
docker compose exec -T -w /var/www php php -l app/Http/Middleware/AddSecurityHeaders.php
docker compose exec -T -w /var/www php php -l config/security.php
docker compose exec -T -w /var/www php php artisan config:clear
curl.exe -s -I http://localhost:8000/api/v1/events
docker compose exec -T -w /var/www php php artisan test --filter=SecurityHeadersTest
```

Sortie `curl -I` (relevé final) :

```text
HTTP/1.1 200 OK
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: camera=(), microphone=(), geolocation=()
Content-Security-Policy: default-src 'self'; base-uri 'self'; frame-ancestors 'none';
    object-src 'none'; img-src 'self' data: blob: https:; style-src 'self' 'unsafe-inline';
    script-src 'self'; connect-src 'self' 'http://localhost:5173' 'http://localhost:8000';
    form-action 'self'
Strict-Transport-Security: max-age=31536000; includeSubDomains
```

`X-Powered-By` est absent. Le test filtré passe : `1 passed (11 assertions)`.

---

## 3. Journaux et erreurs génériques

Ajouts :

- `backend/app/Logging/RedactSensitiveProcessor.php`
- `backend/tests/Unit/RedactSensitiveProcessorTest.php`
- `bootstrap/app.php` (fallback JSON:API 500 + gestion explicite `ThrottleRequestsException` et `HttpExceptionInterface`)
- `backend/tests/Feature/Api/V1/ApiErrorHandlingTest.php`

```powershell
docker compose exec -T -w /var/www php php artisan test --filter=RedactSensitiveProcessorTest
docker compose exec -T -w /var/www php php artisan test --filter=ApiErrorHandlingTest
docker compose exec -T -w /var/www php php artisan test --filter='MeDashboardApiTest|ApiErrorHandlingTest|LoginAndThrottleTest|PasswordResetTest|SecurityHeadersTest'
```

```text
RedactSensitiveProcessorTest ... 1 passed (13 assertions)
ApiErrorHandlingTest ........... 1 passed (7 assertions)
Filtrage erreurs + throttle .... 14 passed (83 assertions)
```

> Le premier passage de la suite complète a révélé une régression : le fallback `Throwable` transformait les `429` de throttling en `500`. Un render dédié à `ThrottleRequestsException` conserve désormais le statut `429` et l'en-tête `Retry-After`. Le deuxième passage a révélé le même écueil pour les `403` volontaires (`abort_unless`) : un render `HttpExceptionInterface` préserve maintenant les statuts HTTP délibérés (403/404/409…) sans exposer les messages d'exception. Les tests filtrés ci-dessus valident les deux corrections.

Pint sur les fichiers modifiés :

```powershell
docker compose exec -T -w /var/www php ./vendor/bin/pint bootstrap/app.php scripts/load_registration.php tests/Feature/SecurityHeadersTest.php tests/Unit/RedactSensitiveProcessorTest.php app/Http/Middleware/AddSecurityHeaders.php app/Logging/RedactSensitiveProcessor.php config/security.php config/logging.php config/sanctum.php app/Repositories/EloquentEventRepository.php tests/Feature/Api/V1/ApiErrorHandlingTest.php
```

```text
FIXED 11 files, 4 style issues fixed
```

---

## 4. Test de charge — capacité 1, 20 inscriptions concurrentes

Script versionné : `backend/scripts/load_registration.php`. Il crée un organisateur, 20 participants, un événement publié de capacité 1, lance 20 `POST /api/v1/events/{id}/registrations` en parallèle avec des tokens Sanctum, vérifie le résultat puis **supprime toutes ses données temporaires**.

```powershell
docker compose exec -T -w /var/www php php scripts/load_registration.php
```

Dernière exécution :

```json
{
    "capacity": 1,
    "requests": 20,
    "status_codes": {
        "201": 1,
        "409": 19
    },
    "confirmed_registrations": 1,
    "reserved_count": 1,
    "pass": true
}
```

Contrôle après nettoyage :

```powershell
docker compose exec -T mysql mysql -uroot -prootsecret -N -e "SELECT (SELECT COUNT(*) FROM events),(SELECT COUNT(*) FROM users),(SELECT COUNT(*) FROM registrations),(SELECT COUNT(*) FROM personal_access_tokens);" events
```

```text
22  41  150  0
```

> Une exécution intermédiaire a enregistré un code `0` (connexion interrompue côté client) en plus de `201`/`409` ; le critère métier restait respecté (1 confirmation, `reserved_count = 1`). Le script a été corrigé pour exécuter le nettoyage dans un bloc `finally` avant `exit`.

---

## 5. Test de restauration MySQL

```powershell
docker compose exec -T mysql sh -lc "mysqldump -uroot -prootsecret events > /tmp/p12_events_dump.sql"
docker compose exec -T mysql mysql -uroot -prootsecret -e "DROP DATABASE IF EXISTS events_restore_test; CREATE DATABASE events_restore_test;"
docker compose exec -T mysql sh -lc "mysql -uroot -prootsecret events_restore_test < /tmp/p12_events_dump.sql"
docker compose exec -T -w /var/www php sh -lc "DB_DATABASE=events_restore_test php artisan migrate --force"
docker compose exec -T mysql mysql -uroot -prootsecret -D events_restore_test -e "SELECT COUNT(*) AS events FROM events; SELECT COUNT(*) AS users FROM users; SELECT COUNT(*) AS registrations FROM registrations; SELECT COUNT(*) AS categories FROM categories;"
docker compose exec -T mysql mysql -uroot -prootsecret -D events -e "SELECT COUNT(*) AS events FROM events; SELECT COUNT(*) AS users FROM users; SELECT COUNT(*) AS registrations FROM registrations; SELECT COUNT(*) AS categories FROM categories;"
docker compose exec -T mysql sh -lc "mysql -uroot -prootsecret -e 'DROP DATABASE events_restore_test;' && rm -f /tmp/p12_events_dump.sql"
```

Résultat :

```text
INFO  Nothing to migrate.

Source  : events 22 | users 41 | registrations 150 | categories 7
Restauré: events 22 | users 41 | registrations 150 | categories 7
```

La base scratch et le dump ont été supprimés après vérification.

---

## 6. Accessibilité — Lighthouse

Préparation d'un événement publié de démonstration pour la page détail, puis récupération des cookies d'un compte organisateur pour les pages privées.

```powershell
cd $env:TEMP\p10-playwright
npx --yes lighthouse http://localhost:5173/ --only-categories=accessibility --chrome-flags="--headless=new --no-sandbox --disable-gpu" --output=json --output-path=./p12-lh-home.json --quiet
npx --yes lighthouse http://localhost:5173/evenements --only-categories=accessibility --chrome-flags="--headless=new --no-sandbox --disable-gpu" --output=json --output-path=./p12-lh-public.json --quiet
npx --yes lighthouse http://localhost:5173/connexion --only-categories=accessibility --chrome-flags="--headless=new --no-sandbox --disable-gpu" --output=json --output-path=./p12-lh-login.json --quiet
npx --yes lighthouse http://localhost:5173/evenements/evenement-accessibilite-clavier --only-categories=accessibility --chrome-flags="--headless=new --no-sandbox --disable-gpu" --output=json --output-path=./p12-lh-detail.json --quiet
node p12_get_cookies.mjs
npx --yes lighthouse http://localhost:5173/tableau-de-bord --only-categories=accessibility --extra-headers=./p12-auth-headers.json --chrome-flags="--headless=new --no-sandbox --disable-gpu" --output=json --output-path=./p12-lh-dashboard.json --quiet
npx --yes lighthouse http://localhost:5173/mes-evenements --only-categories=accessibility --extra-headers=./p12-auth-headers.json --chrome-flags="--headless=new --no-sandbox --disable-gpu" --output=json --output-path=./p12-lh-mes-evenements.json --quiet
```

Résultats finaux (`FAILED_AUDITS none` sur chaque page) :

```text
HOME_ACCESSIBILITY          100
PUBLIC_ACCESSIBILITY        100
LOGIN_ACCESSIBILITY         100
DETAIL_ACCESSIBILITY        100
DASHBOARD_ACCESSIBILITY     100
MES_EVENEMENTS_ACCESSIBILITY 100
```

Correctifs appliqués pendant l'audit :

- `frontend/src/components/ui/progress.jsx` : `aria-label` obligatoire sur `role="progressbar"`.
- `frontend/src/pages/DashboardPage.jsx` et `GestionEvenementsPage.jsx` : libellés FR explicites (« Taux de remplissage : … % »).
- `frontend/src/components/ui/card.jsx` : `CardTitle as="h1"` utilisé sur Connexion et Détail événement (un seul `h1` par page).
- Navigation clavier vérifiée via Playwright : premier tab stop = « Gestion des événements », `lang="fr"`, aucun bouton icône sans label, aucune image sans `alt`.

---

## 7. Tests complets

```powershell
docker compose exec -T -w /var/www php php artisan test
cd frontend
npm run lint
npm run build
cd ..
```

Résultat backend : `112 passed (537 assertions)` — durée 498.90 s.

Résultat frontend :

```text
> frontend@0.0.0 lint
> eslint .
[PASS]

✓ built in 13.87s
```

Le seul avertissement Vite concerne la taille du bundle (`> 500 kB`), sans impact sur la sécurité ni l'accessibilité.

---

## 8. CI et production

- `.github/workflows/ci.yml` : jobs `backend`, `frontend`, `production-install` avec audits, tests, lint, build et vérification `--no-dev`.
- `docs/security.md` : checklist §4.3 complète, relevé d'en-têtes, utilisateur MySQL least-privilege et procédure de suppression des comptes de test.
- Aucun environnement de production fourni : la suppression des comptes de démonstration y est **documentée**, pas exécutée localement.
