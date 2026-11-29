# Gestion des événements et inscriptions

Plateforme de création d'événements, de gestion des places disponibles et de suivi des inscriptions.

**Stack cible :** Laravel 13 (API) · MySQL 8.4 · React 19 + TypeScript + Vite · shadcn/ui · Tailwind CSS 4.  
**État :** Phase 1 — environnement et API Laravel 13 initialisée (Sanctum, routes `api/v1`, erreurs JSON:API, locale française). Les phases suivantes sont décrites dans [`ROADMAP.md`](ROADMAP.md).

## Prérequis

- Docker Desktop avec Docker Compose v2 (services `php`, `node`, `mysql`, `redis`, `mailpit`)
- PHP 8.5.13 (minimum 8.3) avec `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd`
- Composer 2, Node.js v26.13.1 (LTS), Git
- MySQL 8.4 (le serveur est fourni par Docker ; un client 8.x est recommandé en local)

## Démarrage en 3 commandes

```bash
cp .env.example .env
docker compose up -d
docker compose ps
```

Le serveur de développement Laravel se lance avec :

```bash
docker compose exec php php artisan serve --host=0.0.0.0 --port=8000
```

L'API répondra sur `http://localhost:8000` (healthcheck `GET /up`, routes sous `/api/v1`) et Mailpit sur `http://localhost:8025`.  
Si `backend/.env` n'existe pas : `cp backend/.env.example backend/.env` puis `docker compose exec php php artisan key:generate`.

## Commandes utiles

| Commande | Description |
|---|---|
| `docker compose up -d` | Démarre PHP 8.5.13, Node 26.13.1, MySQL 8.4, Redis et Mailpit en arrière-plan |
| `docker compose down` | Arrête les conteneurs (les données MySQL sont conservées) |
| `docker compose logs -f` | Suit les journaux de tous les services |
| `docker compose exec php php -v` | Affiche la version de PHP dans le conteneur |
| `docker compose exec php composer -V` | Affiche la version de Composer dans le conteneur |
| `docker compose exec node node -v` | Affiche la version de Node dans le conteneur frontend |
| `docker compose exec mysql mysql --version` | Vérifie la version du serveur MySQL 8.4 |
| `docker compose exec php php artisan route:list` | Liste les routes, y compris le préfixe `api/v1` |
| `docker compose exec php php artisan test` | Lance les tests backend |
| `docker compose exec php ./vendor/bin/pint --test` | Vérifie le formatage PHP |
| `php -v` · `composer -V` · `node -v` · `git --version` | Vérifie les versions installées sur l'hôte |
| `git check-ignore -v .env backend/.env` | Confirme que les fichiers `.env` ne sont pas suivis par Git |

## Documentation

- [`ROADMAP.md`](ROADMAP.md) — feuille de route complète
- [`backend/README.md`](backend/README.md) — installation et commandes de l'API Laravel
- [`docs/phase0-commands.md`](docs/phase0-commands.md) — journal des commandes exécutées en Phase 0
- [`docs/phase1-commands.md`](docs/phase1-commands.md) — journal des commandes exécutées en Phase 1
- `docs/architecture.md`, `docs/database.md`, `docs/api.md`, `docs/security.md`, `docs/deployment.md` — à rédiger dans les phases suivantes
