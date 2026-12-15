# Backend — API Laravel 13

API REST versionnée `api/v1` pour la gestion des événements et des inscriptions.

## État

Backend fonctionnel jusqu'à la Phase 13 : API `api/v1` (événements, inscriptions, auth Fortify/Sanctum, rôles Spatie), notifications, durcissement sécurité et documentation/déploiement. Voir `../CHANGELOG.md` et `../ROADMAP.md`.

## Versions

- Laravel `13.11.0` (framework `13.44.1`)
- PHP `8.5.13` dans le conteneur `php`
- MySQL `8.4` dans le conteneur `mysql`
- Sanctum `4.5.0`

## Démarrage (Docker)

Depuis la racine du dépôt :

```bash
docker compose up -d
docker compose exec php php artisan migrate:fresh --seed
docker compose exec php php artisan serve --host=0.0.0.0 --port=8000
```

L'API répond sur `http://localhost:8000` et le healthcheck sur `GET /up`.  
`migrate:fresh --seed` recrée toutes les tables et charge le jeu de démonstration (34 utilisateurs, 5 catégories, 20 événements, 148 inscriptions).

## Variables d'environnement

Copier `.env.example` vers `.env` si vous travaillez hors Docker, puis générer la clé :

```bash
cp .env.example .env
php artisan key:generate
```

Variables principales :

| Variable | Valeur Docker par défaut | Rôle |
|---|---|---|
| `APP_URL` | `http://localhost:8000` | URL de l'API |
| `FRONTEND_URL` | `http://localhost:5173` | Origine autorisée par CORS (Sanctum SPA) |
| `APP_LOCALE` | `fr` | Langue des messages |
| `APP_FAKER_LOCALE` | `fr_FR` | Jeux de données de démonstration |
| `DB_CONNECTION` | `mysql` | Pilote de base de données |
| `DB_HOST` | `mysql` | Hôte du service Docker |
| `DB_DATABASE` | `events` | Base de données |
| `DB_USERNAME` / `DB_PASSWORD` | `events` / `secret` | Utilisateur applicatif |
| `SANCTUM_STATEFUL_DOMAINS` | `localhost,localhost:5173,127.0.0.1,127.0.0.1:8000` | Domaines autorisés pour les cookies de session SPA |

## Commandes utiles

| Commande | Description |
|---|---|
| `docker compose exec php php artisan route:list` | Liste toutes les routes, y compris le préfixe `api/v1` |
| `docker compose exec php php artisan test` | Lance la suite de tests |
| `docker compose exec php ./vendor/bin/pint --test` | Vérifie le formatage du code |
| `docker compose exec php php artisan migrate:fresh --seed` | Recrée le schéma et charge le jeu de démonstration |
| `docker compose exec php php artisan db:seed` | Recharge uniquement les données de démonstration |
| `docker compose exec php php artisan migrate:status` | Affiche l'état des migrations |
| `docker compose exec php php artisan tinker` | Console interactive Laravel |

## Base de données (Phase 2)

Migrations, dans l'ordre :

1. `0001_01_01_000000_create_users_table` — table Laravel de base.
2. `2026_11_30_185210_add_fields_to_users_table` — `phone` et `statut`.
3. `2026_11_30_185218_create_categories_table` — catégories (`nom` et `slug` uniques).
4. `2026_11_30_185227_create_events_table` — événements, soft deletes, index et FK.
5. `2026_11_30_185235_create_registrations_table` — inscriptions, unicité `(event_id, user_id)` et FK.

Le détail du MCD, des index et des règles de concurrence est dans [`docs/database.md`](../docs/database.md).

### Modèles et factories

- `app/Models/Category.php`, `Event.php`, `Registration.php` — relations Eloquent et casts de dates.
- `app/Models/User.php` — relations `organizedEvents()` et `registrations()`, champs `phone` / `statut`.
- `database/factories/CategoryFactory.php`, `EventFactory.php`, `RegistrationFactory.php` — états `Event` : `published`, `cancelled`, `completed`, `past`, `full` ; états `Registration` : `cancelled`, `waitlisted`.

### Seeder de démonstration

`DatabaseSeeder` crée 1 admin, 3 organisateurs, 30 participants, 5 catégories, 20 événements (publiés, complets, brouillons, annulés, passés) et 148 inscriptions.  
Compte admin : `admin@evenements.test` / `password`. Les rôles seront attribués en Phase 4.

## Structure Phase 1

- `bootstrap/app.php` : routage `routes/api/v1.php` avec préfixe `api/v1`, `statefulApi()`, throttle `api`, erreurs JSON:API.
- `routes/api/v1.php` : routes versionnées (actuellement `GET /user` protégé par `auth:sanctum`).
- `config/cors.php` : origine unique `FRONTEND_URL`, `supports_credentials => true`.
- `config/app.php` : `locale = fr`, `faker_locale = fr_FR`.
- `lang/fr/` : messages de validation, d'authentification, de mot de passe et de pagination en français.
- `app/Providers/AppServiceProvider.php` : limiteurs `api` (60/min), `login` (5/min par e-mail + IP), `registration` (10/heure par IP).
- `app/Http/Controllers/Api/V1/Controller.php` : contrôleur de base avec `jsonApiError()`.
- `tests/Feature/Api/V1/ApiBootstrapTest.php` : healthcheck `200` et route protégée `401` JSON sans en-tête `Accept`.

## Qualité / tests

```bash
docker compose exec php php artisan test
docker compose exec php ./vendor/bin/pint --test
docker compose exec php ./vendor/bin/phpstan analyse --memory-limit=512M
```

Les tests utilisent SQLite en mémoire (`tests/TestCase.php` force `DB_CONNECTION=sqlite` avant le démarrage de l'application) : `php artisan test` ne modifie jamais la base MySQL de développement.

## Documentation API

- Référence fonctionnelle : `../docs/api.md`
- Export OpenAPI (Scribe) : `../docs/openapi.yaml`
- Collection Postman (Scribe) : `../docs/postman-collection.json`
- UI Scribe locale : `http://localhost:8000/docs` (après `php artisan scribe:generate`)

## Production

- Modèle d'env : `.env.production.example`
- Dockerfiles prod : `../docker/php/Dockerfile.prod`, `../docker/nginx/Dockerfile`
- Guide : `../docs/deployment.md`

