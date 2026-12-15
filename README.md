# Gestion des événements et inscriptions

Plateforme de création d'événements, de gestion des places disponibles et de suivi des inscriptions.

**Stack :** Laravel 13 (API) · MySQL 8.4 · React 19 (JavaScript) + Vite · Tailwind CSS 4 / shadcn-style · Sanctum/Fortify.  
**État :** Phase 14 — recette et livraison (jeu de démo, script F1–F11, preuves). Le détail des phases est dans [`ROADMAP.md`](ROADMAP.md).

## Comptes de démonstration (local)

Jeu chargé par `docker compose exec php php artisan migrate:fresh --seed` (mot de passe : `password`, **à changer en production**) :

| Rôle | E-mail |
|---|---|
| Admin | `admin@evenements.test` |
| Organisateur | `organisateur1@evenements.test` |
| Participant | `virginie.cousin@example.net` |

Script de recette détaillé : [`docs/recette.md`](docs/recette.md).

## Prérequis

- Docker Desktop avec Docker Compose v2 (services `php`, `node`, `mysql`, `redis`, `mailpit`)
- PHP 8.5.13 (minimum 8.3) avec `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd`
- Composer 2, Node.js v26.13.1 (LTS), Git
- MySQL 8.4 (le serveur est fourni par Docker ; un client 8.x est recommandé en local)

## Démarrage en 3 commandes

```bash
cp .env.example .env
docker compose up -d
docker compose exec php php artisan migrate:fresh --seed
```

> `migrate:fresh --seed` recrée le schéma et charge le jeu de démonstration. Ne l'utilisez pas sur une base contenant des données à conserver.

Le serveur de développement Laravel se lance avec :

```bash
docker compose exec php php artisan serve --host=0.0.0.0 --port=8000
```

L'API répondra sur `http://localhost:8000` (healthcheck `GET /up`, routes sous `/api/v1`) et Mailpit sur `http://localhost:8025`.  
Si `backend/.env` n'existe pas : `cp backend/.env.example backend/.env` puis `docker compose exec php php artisan key:generate`.

## Commandes utiles

| Commande | Description |
|---|---|
| `docker compose up -d` | Démarre PHP 8.5.13, Node 26.13.1, MySQL 8.4, Redis et Mailpit |
| `docker compose down` | Arrête les conteneurs (les données MySQL sont conservées) |
| `docker compose logs -f` | Suit les journaux de tous les services |
| `docker compose exec php php artisan serve --host=0.0.0.0 --port=8000` | Lance l'API Laravel |
| `docker compose exec node npm run dev` | Lance le frontend Vite |
| `docker compose exec php php artisan migrate:fresh --seed` | Recrée le schéma et charge le jeu de démonstration |
| `docker compose exec php php artisan test` | Lance les tests backend |
| `docker compose exec php ./vendor/bin/pint --test` | Vérifie le formatage PHP |
| `docker compose exec php ./vendor/bin/phpstan analyse --memory-limit=512M` | Analyse statique (Larastan) |
| `docker compose exec node npm run lint` | Lint frontend |
| `docker compose exec node npm run build` | Build frontend |
| `docker compose exec php php artisan scribe:generate` | Régénère la doc OpenAPI/Scribe |

## Documentation

- [`ROADMAP.md`](ROADMAP.md) — feuille de route complète
- [`backend/README.md`](backend/README.md) — installation et commandes de l'API Laravel
- [`frontend/README.md`](frontend/README.md) — installation et commandes du frontend
- [`docs/architecture.md`](docs/architecture.md) — architecture monorepo / couches / flux
- [`docs/database.md`](docs/database.md) — MCD, tables, index, contraintes et règles de concurrence
- [`docs/api.md`](docs/api.md) — contrat API v1 (référence fonctionnelle)
- [`docs/openapi.yaml`](docs/openapi.yaml) — export OpenAPI généré par Scribe
- [`docs/postman-collection.json`](docs/postman-collection.json) — collection Postman générée par Scribe
- [`docs/security.md`](docs/security.md) — checklist sécurité et procédures
- [`docs/deployment.md`](docs/deployment.md) — déploiement, variables de prod, rollback
- [`docs/adr/`](docs/adr/) — décisions d'architecture (ADR-001 à ADR-009)
- [`docs/recette.md`](docs/recette.md) — script de recette F1–F11 et livraison
- [`docs/phase0-commands.md`](docs/phase0-commands.md) à [`docs/phase14-commands.md`](docs/phase14-commands.md) — journaux de commandes

Documentation API générée (Scribe) en local : lancer le backend puis ouvrir `http://localhost:8000/docs` (aussi `/docs.openapi`, `/docs.postman`).



## Limitations connues (V2)

- Les captures d'écran de recette GUI doivent être prises manuellement lors de la démo (`docs/recette/captures/`).
- La liste d'attente (`waitlisted`) n'est pas exposée comme flux utilisateur complet (modèle présent, parcours V2).
- Aucun paiement/billetterie, pas de check-in QR, pas d'export PDF (hors périmètre MVP).
- Les textes FR sont centralisés côté frontend mais pas gérés via i18n runtime.
- Un déploiement distant réel nécessite une cible/credentials (non fournis ici) ; une validation prod-like locale Docker Compose a été exécutée.




