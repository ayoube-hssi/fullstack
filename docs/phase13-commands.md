# Phase 13 — Commandes et livrables

Date : 2026-12-15  
Objectif : documentation finale, export OpenAPI (Scribe), Dockerfiles de production, CI renforcée et guide de déploiement.

Toutes les commandes sont lancées depuis `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack` (PowerShell), sauf mention contraire.

---

## 1. État de départ

```powershell
docker compose ps --status running --format "table {{.Name}}\t{{.Status}}"
```

Conteneurs actifs : `events-php` (Up 25 hours), `events-node` (Up 3 days), `events-mysql` (healthy), `events-redis`, `events-mailpit`.

---

## 2. Configuration Scribe et export OpenAPI

La config Scribe existait déjà (`backend/config/scribe.php`). Ajustements :
- titre/description/introduction en français ;
- `base_url` piloté par `SCRIBE_BASE_URL` (fallback `APP_URL`) ;
- `use_csrf` activé pour le bouton "Try it out" (Sanctum SPA) ;
- bloc `auth` activé (Bearer + note Sanctum SPA/2FA/rôles).

Génération :

```powershell
docker compose exec -T -w /var/www php php artisan scribe:generate --no-interaction
```

Résultat (extrait) :

```text
[GET] api/v1/events ............................................... 3 s DONE
[GET] api/v1/events/{event} .................................. 252.62ms DONE
...
Generating Postman collection in storage/app/private/scribe/ ...... 2 s DONE
Generating OpenAPI specification in storage/app/private/scribe/  258.47ms DONE
All done ........................................ http://localhost:8000/docs
```

Exports copiés dans `docs/` pour livraison :

```powershell
Copy-Item backend/storage/app/private/scribe/openapi.yaml docs/openapi.yaml -Force
Copy-Item backend/storage/app/private/scribe/collection.json docs/postman-collection.json -Force
```

Fichiers livrés : `docs/openapi.yaml`, `docs/postman-collection.json`, `backend/config/scribe.php`.

> Note : Scribe émet des avertissements "No bodyParameters() method..." sur certaines Form Requests Fortify/custom (extraction depuis `rules()` uniquement). Les endpoints sont bien présents dans la spec.

---

## 3. Documentation

Fichiers créés/mis à jour :

- `docs/architecture.md` — vue d'ensemble, couches backend, structure frontend, infra dev/prod, CI, liens ADR.
- `docs/deployment.md` — variables prod, Dockerfiles, procédure Docker Compose, reverse proxy same-origin, mise à jour sans interruption, post-déploiement, monitoring, rollback.
- `docs/api.md` — ajout des liens vers Scribe/OpenAPI/Postman.
- `README.md` — état Phase 13, commandes utiles, index documentation complet.
- `backend/README.md` — état, commandes qualité, section doc API + production.
- `frontend/README.md` — nouveau (stack, démarrage, variables, scripts, structure).
- `docs/adr/` — ADR-001 à ADR-009 présents (décisions structurantes).

---

## 4. Dockerfiles de production

Fichiers ajoutés :

- `docker/php/Dockerfile.prod` — multi-stage : `composer install --no-dev --optimize-autoloader` puis PHP-FPM 8.5 + extensions (pdo_mysql, gd, zip, intl, bcmath, pcntl, exif, opcache), `expose_php=Off`.
- `docker/nginx/Dockerfile` + `docker/nginx/default.conf` — Nginx servant `backend/public` et proxy FastCGI vers `php:9000`.
- `docker/frontend/Dockerfile` + `docker/frontend/nginx.conf` — build Vite (Node 22, `VITE_*` au build) puis Nginx statique avec fallback SPA.
- `docker-compose.prod.yml` — stack prod (php, nginx, frontend, mysql, redis) avec volumes persistants.
- `.dockerignore` — exclusion `.git`, vendor/node_modules, `.env`, logs/caches, docs.

Validation compose :

```powershell
$env:DB_PASSWORD='x'; $env:DB_ROOT_PASSWORD='x'; docker compose -f docker-compose.prod.yml config --quiet
# (exit code 0, config OK)
```

> Les images n'ont pas été construites/poussées faute de registre/cible de déploiement dans cet environnement ; les Dockerfiles et la config compose sont validés statiquement.

---

## 5. CI GitHub Actions

`.github/workflows/ci.yml` renforcé :

- **Backend** : Composer install, `composer audit`, `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse --memory-limit=512M`, `php artisan test`.
- **Frontend** : `npm ci`, `npm audit --audit-level=high`, `npm run lint`, `npm run test --if-present`, `npm run build`.
- **Production** : `composer install --no-dev --optimize-autoloader` + vérification `vendor/laravel/boost` absent.

---

## 6. Vérifications exécutées

### 6.1 Pint

```powershell
docker compose exec -T -w /var/www php ./vendor/bin/pint --test
```

Après correction automatique des fichiers touchés (CategoryController, scribe config, routes) :

```text
PASS ............................................................ 1 file
```

### 6.2 Larastan

```powershell
docker compose exec -T -w /var/www php ./vendor/bin/phpstan analyse --memory-limit=512M
```

Résultat final :

```text
[OK] No errors
```

Correction appliquée : simplification de `RedactSensitiveProcessor` (suppression de checks redondants signalés par PHPStan niveau 5) + test unitaire de régression conservé vert.

### 6.3 Tests backend

```powershell
docker compose exec -T -w /var/www php php artisan test
```

Résultat :

```text
Tests:    112 passed (537 assertions)
Duration: 678.63s
```

### 6.4 Frontend lint / build

```powershell
docker compose exec -T -w /app node npm run lint
docker compose exec -T -w /app node npm run build
```

Résultats :

```text
> frontend@0.0.0 lint
> eslint .

> frontend@0.0.0 build
> vite build
✓ 1941 modules transformed.
✓ built in 2m 19s
```

(build : warning chunk > 500 kB existant, non bloquant)

### 6.5 Validation config production

```powershell
$env:DB_PASSWORD='x'; $env:DB_ROOT_PASSWORD='x'; docker compose -f docker-compose.prod.yml config --quiet
# exit code 0
```

---

## 7. Limites / non exécuté

- Déploiement réel non effectué (aucun serveur/cible/credentials fournis). La procédure est documentée dans `docs/deployment.md`.
- Build des images Docker de production non exécuté dans cet environnement (validation statique compose/Dockerfiles uniquement).
- Les avertissements Scribe "No bodyParameters()" sont dus aux Form Requests sans méthode `bodyParameters()` ; la spec OpenAPI est générée et les routes sont documentées.
