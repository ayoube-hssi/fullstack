# Déploiement — Gestion des événements

Ce document décrit le déploiement de type production (Phase 13). Il complète `backend/.env.production.example` et `docker-compose.prod.yml`.

## 1. Prérequis

- Serveur Linux avec Docker + Docker Compose v2.
- Nom de domaine + TLS (reverse proxy ou terminaison TLS en amont).
- Accès à un registre DNS (ex. `api.exemple.test` et `exemple.test`).
- Secrets gérés hors dépôt (coffre / variables d'environnement du fournisseur).

## 2. Variables d'environnement (production)

Source de référence : `backend/.env.production.example`.

| Variable | Valeur attendue (prod) | Notes |
|---|---|---|
| `APP_NAME` | `Gestion des événements` | |
| `APP_ENV` | `production` | Obligatoire |
| `APP_KEY` | généré | `php artisan key:generate --show` |
| `APP_DEBUG` | `false` | Ne jamais activer en prod |
| `APP_URL` | `https://api.exemple.test` | URL publique de l'API |
| `FRONTEND_URL` | `https://exemple.test` | Origine SPA (CORS/Sanctum) |
| `APP_LOCALE` | `fr` | |
| `LOG_CHANNEL` | `stack` / `daily` | selon stratégie |
| `LOG_LEVEL` | `info` | |
| `DB_CONNECTION` | `mysql` | |
| `DB_HOST` | `mysql` (docker) / hôte managé | |
| `DB_DATABASE` | nom de base | |
| `DB_USERNAME` | utilisateur applicatif **least privilege** | pas de DDL |
| `DB_PASSWORD` | secret coffre | |
| `SESSION_DRIVER` | `database` (ou redis) | |
| `SESSION_DOMAIN` | `.exemple.test` | pour cookies SPA same-site |
| `SESSION_SECURE_COOKIE` | `true` | HTTPS uniquement |
| `SANCTUM_STATEFUL_DOMAINS` | `exemple.test,api.exemple.test` | sans joker |
| `SANCTUM_TOKEN_EXPIRATION` | `1440` (ou politique) | minutes |
| `SECURITY_HSTS_*` | activé | voir `.env.production.example` |
| `QUEUE_CONNECTION` | `database` (ou redis) | workers requis |
| `CACHE_STORE` | `database`/`redis` | |
| `MAIL_MAILER` | `resend` (ou SMTP prod) | |
| `RESEND_API_KEY` | secret coffre | ne pas committer |
| `MAIL_FROM_*` | adresse vérifiée | |

Variables frontend (build-time) : `VITE_API_BASE_URL` (ex. `/api/v1` derrière reverse proxy same-origin, ou `https://api.exemple.test/api/v1`), `VITE_APP_NAME`.

## 3. Images de production

- `docker/php/Dockerfile.prod` : multi-stage (Composer sans dev) → PHP-FPM 8.5 + extensions + opcache, `expose_php=Off`.
- `docker/nginx/Dockerfile` : Nginx servant `backend/public` et proxy vers PHP-FPM.
- `docker/frontend/Dockerfile` : build Vite (Node 22) → Nginx statique (SPA fallback).

Build local de contrôle :

```bash
docker build -f docker/php/Dockerfile.prod -t events-php:prod .
docker build -f docker/nginx/Dockerfile -t events-nginx:prod .
docker build -f docker/frontend/Dockerfile -t events-frontend:prod .
```

## 4. Déploiement (Docker Compose)

1. Préparer les secrets :

```bash
cp backend/.env.production.example backend/.env
# Éditer backend/.env avec les vraies valeurs (coffre)
```

2. Démarrer :

```bash
docker compose -f docker-compose.prod.yml up -d --build
```

3. Initialiser l'application :

```bash
docker compose -f docker-compose.prod.yml exec php php artisan key:generate --force
docker compose -f docker-compose.prod.yml exec php php artisan migrate --force
docker compose -f docker-compose.prod.yml exec php php artisan storage:link
docker compose -f docker-compose.prod.yml exec php php artisan config:cache
docker compose -f docker-compose.prod.yml exec php php artisan route:cache
docker compose -f docker-compose.prod.yml exec php php artisan view:cache
```

4. Vérifier :

```bash
curl -I https://api.exemple.test/up
```

## 5. Reverse proxy / same-origin (recommandé)

Pour éviter les complexités CORS/cookies cross-site, placer un reverse proxy (Caddy/Nginx/Traefik) devant :

- `https://exemple.test/` → conteneur frontend (statique)
- `https://exemple.test/api/` → conteneur nginx API
- `https://exemple.test/sanctum/` → conteneur nginx API
- `https://exemple.test/docs` → conteneur nginx API (si exposé)

Dans ce mode : `VITE_API_BASE_URL=/api/v1`, `APP_URL=https://exemple.test`, `FRONTEND_URL=https://exemple.test`, `SESSION_DOMAIN=exemple.test`, `SANCTUM_STATEFUL_DOMAINS=exemple.test`.

TLS : terminaison au reverse proxy ; HSTS activé (`SECURITY_HSTS_ENABLED=true`).

## 6. Procédure de mise à jour sans interruption (référence)

```bash
php artisan down --render="errors::503" --retry=60
git pull
docker compose -f docker-compose.prod.yml build php nginx frontend
docker compose -f docker-compose.prod.yml up -d
docker compose -f docker-compose.prod.yml exec php composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
docker compose -f docker-compose.prod.yml exec php php artisan migrate --force
docker compose -f docker-compose.prod.yml exec php php artisan optimize
php artisan up
```

> Adapter selon la plateforme (Forge/Cloud/VPS). Sur un déploiement par images immuables, builder les images en CI puis remplacer les conteneurs.

## 7. Post-déploiement

- Vérifier `GET /up` (200).
- Vérifier les en-têtes de sécurité (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, CSP, HSTS).
- Vérifier `php artisan about` et la connexion DB.
- Contrôler la file (`failed_jobs`) et les logs.
- Lancer un smoke test : login, liste événements, inscription, annulation.

## 8. Monitoring / exploitation

- **Healthcheck** : `GET /up` (Laravel) + healthcheck MySQL Docker.
- **Logs** : canal `daily`/`stack` ; centraliser vers le fournisseur (CloudWatch/ELK/etc.) ; données sensibles masquées par `RedactSensitiveProcessor`.
- **Files** : surveiller `failed_jobs` ; relancer avec `php artisan queue:retry all` après correction.
- **Scheduler** : exécuter `php artisan schedule:run` chaque minute (cron système ou conteneur scheduler).
- **Sauvegardes** : dump MySQL régulier + test de restauration (procédure validée en Phase 12, voir `docs/security.md`).
- **Alertes** : 5xx, taux d'échec jobs, latence DB, espace disque.

## 9. Rollback

- Conserver la release N-1 (image/tag git précédent).
- Rollback applicatif : redéployer l'image/tag N-1, `php artisan optimize:clear`.
- Rollback DB : uniquement via sauvegarde testée ; les migrations destructives doivent être évitées / planifiées.
- Ne jamais utiliser `migrate:fresh` en production.

## 10. Sécurité (rappel)

La checklist complète est dans `docs/security.md`. Points bloquants avant mise en prod :
- `APP_DEBUG=false`, HTTPS, cookies sécurisés, CORS explicite.
- Secrets hors dépôt.
- Comptes de test supprimés (procédure §5.3 de `docs/security.md`).
- Utilisateur MySQL runtime sans DDL.
- Audits Composer/npm sans vulnérabilité.