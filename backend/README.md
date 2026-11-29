# Backend — API Laravel 13

API REST versionnée `api/v1` pour la gestion des événements et des inscriptions.

## État

Phase 1 terminée : squelette Laravel 13, Sanctum installé, erreurs API en JSON:API, locale française, limiteurs de débit et tests de base.

## Versions

- Laravel `13.11.0` (framework `13.44.1`)
- PHP `8.5.13` dans le conteneur `php`
- MySQL `8.4` dans le conteneur `mysql`
- Sanctum `4.5.0`

## Démarrage (Docker)

Depuis la racine du dépôt :

```bash
docker compose up -d
docker compose exec php php artisan migrate --force
docker compose exec php php artisan serve --host=0.0.0.0 --port=8000
```

L'API répond sur `http://localhost:8000` et le healthcheck sur `GET /up`.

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
| `FRONTEND_URL` | `http://localhost:5173` | Origine autorisée par CORS ( Sanctum SPA ) |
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
| `docker compose exec php php artisan migrate:fresh` | Recrée le schéma depuis les migrations |
| `docker compose exec php php artisan tinker` | Console interactive Laravel |

## Structure Phase 1

- `bootstrap/app.php` : routage `routes/api/v1.php` avec préfixe `api/v1`, `statefulApi()`, throttle `api`, erreurs JSON:API.
- `routes/api/v1.php` : routes versionnées (actuellement `GET /user` protégé par `auth:sanctum`).
- `config/cors.php` : origine unique `FRONTEND_URL`, `supports_credentials => true`.
- `config/app.php` : `locale = fr`, `faker_locale = fr_FR`.
- `lang/fr/` : messages de validation, d'authentification, de mot de passe et de pagination en français.
- `app/Providers/AppServiceProvider.php` : limiteurs `api` (60/min), `login` (5/min par e-mail + IP), `registration` (10/heure par IP).
- `app/Http/Controllers/Api/V1/Controller.php` : contrôleur de base avec `jsonApiError()`.
- `tests/Feature/Api/V1/ApiBootstrapTest.php` : healthcheck `200` et route protégée `401` JSON sans en-tête `Accept`.

## Tests

```bash
docker compose exec php php artisan test
```

Résultat attendu en Phase 1 : `4 passed (8 assertions)`.
