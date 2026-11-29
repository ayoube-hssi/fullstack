# Changelog

Toutes les modifications notables de ce projet sont documentées dans ce fichier.  
Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et le projet adhère à [Semantic Versioning](https://semver.org/lang/fr/).

## [Unreleased]

### Added
- Service Docker `node` (`node:26.13.1`) avec `./frontend` monté et port Vite 5173.

### Changed
- Node.js mis à niveau en v26.13.1 sur l'hôte (winget LTS) et dans Docker.
- Image PHP Docker figée sur 8.5.13 (au lieu de 8.4) ; Dockerfile simplifié pour les extensions natives de PHP 8.5.
- Image MySQL Docker figée sur 8.4 ; les versions PHP/Node/MySQL sont paramétrables via `.env.example`.
- `README.md` et `docs/phase0-commands.md` mis à jour avec les nouvelles versions et les commandes exécutées.

### Fixed
- Retrait de `--default-authentication-plugin=mysql_native_password`, non pris en charge par MySQL 8.4.
- Correction de la compilation de l'extension `dom` sous PHP 8.5 (désormais fournie par l'image officielle).

## [0.1.0] - 2026-11-29

### Added
- Phase 0 : structure du dépôt (`backend/`, `frontend/`, `docs/`, `docs/adr/`, `docker/php/`).
- `docker-compose.yml` avec les services `php` (PHP 8.4 + extensions Laravel), `mysql` (MySQL 8), `redis` et `mailpit`.
- `.env.example` avec les variables d'application, de base de données, Redis, mail et Sanctum.
- `.gitignore` couvrant `.env`, `vendor/`, `node_modules/`, `storage/logs/*`, `.phpunit.cache` et `playwright-report/`.
- `README.md` minimal et journal des commandes dans `docs/phase0-commands.md`.
