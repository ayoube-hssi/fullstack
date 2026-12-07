# Phase 6 — Journal des commandes exécutées

**Date :** 2026-12-06 (session de travail)  
**Branche :** `hssi`  
**Répertoire de travail :** `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack`  
**Shell :** PowerShell (Windows), commandes Laravel/Composer/Pint/PHPStan/PHPUnit exécutées dans le conteneur Docker `php`  
**Objectif (ROADMAP §8, Phase 6) :** garantir l'inscription/annulation sans surréservation (transactions + verrouillage), exposer les endpoints d'inscription/export, planifier la réconciliation de capacité et couvrir les cas critiques par des tests (dont concurrence).

> Ce fichier liste les commandes exécutées pendant la Phase 6, avec leur description et le résultat observé. Aucun commit ni push n'a été effectué.

---

## 1. Commandes exécutées

### 1. Vérification de l'environnement Docker

```bash
docker compose ps --status running
```

**Description :** vérifie que les services requis sont démarrés avant toute commande Artisan/Composer.  
**Résultat :** `events-php`, `events-node`, `events-mysql`, `events-redis` et `events-mailpit` actifs.

### 2. Génération du squelette Phase 6

```bash
docker compose exec -T -w /var/www php php artisan make:controller Api/V1/RegistrationController --api
docker compose exec -T -w /var/www php php artisan make:request Api/V1/RegisterRequest
docker compose exec -T -w /var/www php php artisan make:request Api/V1/CancelRegistrationRequest
docker compose exec -T -w /var/www php php artisan make:job ReconcileEventCapacityJob
docker compose exec -T -w /var/www php php artisan make:command ReconcileEventCapacityCommand
```

**Description :** génère les classes de base pour les inscriptions, le job et la commande de réconciliation.  
**Résultat :** fichiers créés puis implémentés.

### 3. Implémentation métier (résumé)

- `RegisterParticipant` : transaction + `lockForUpdate()` sur l'événement et l'inscription existante, contrôles métier (événement publié, deadline non dépassée, doublon confirmé, capacité réelle), réactivation d'une inscription annulée, recalcul `reserved_count` depuis la source `registrations` confirmées, `409` sur conflits métier.
- `CancelRegistration` : transaction + verrous, annulation idempotente, interdiction d'annuler un événement `completed` sauf admin, motif optionnel, recalcul `reserved_count`.
- `ReconcileCapacity` + `ReconcileEventCapacityJob` + commande `events:reconcile-capacity` : recalcul quotidien planifié (`03:10`) avec `withoutOverlapping()` et log des écarts corrigés.
- `RegistrationController` : inscription (`POST /events/{event}/registrations`), liste organisateur filtrée/paginée (`GET /events/{event}/registrations`), export CSV streamé (`GET /events/{event}/registrations/export`), mes inscriptions (`GET /me/registrations`), annulation (`DELETE /registrations/{registration}`).
- `RegistrationResource`/`RegistrationCollection` : sérialisation JSON:API + `included` (`event`, `user`) + `meta.pagination`.
- Routes API v1 ajoutées dans `routes/api/v1.php` (sous `auth:sanctum` + `verified`) ; rendu 404 JSON adapté pour les inscriptions dans `bootstrap/app.php`.

### 4. Tests feature inscriptions

```bash
docker compose exec -T -w /var/www php php artisan test --filter=RegistrationApiTest
```

**Description :** valide les cas nominaux et d'erreur de l'API inscriptions.  
**Résultat :** `PASS — 10 passed (54 assertions)`.

Cas couverts : inscription normale, doublon 409, événement complet 409, deadline dépassée 409, annulation puis réinscription (capacité cohérente), annulation par non-propriétaire 403, listing filtré organisateur, `/me/registrations` avec `include=event`, export CSV (BOM/entêtes FR + échappement formule), annulation d'un événement terminé interdite au participant mais autorisée à l'admin.

### 5. Test de concurrence (anti-surréservation)

```bash
docker compose exec -T -w /var/www php php artisan test --filter=RegistrationConcurrencyTest
```

**Description :** exécute 20 runs concurrents (10 processus PHP simultanés par run, SQLite fichier avec contraintes FK) sur un événement de capacité 1.  
**Résultat :** `PASS — 1 passed (40 assertions)`.

**Observation :** à chaque run, exactement `1` inscription confirmée et `reserved_count == 1` (aucune surréservation, pas de boucle infinie de retry).

### 6. Tests unitaires des actions d'inscription (adaptation compatibilité)

```bash
docker compose exec -T -w /var/www php php artisan test --filter=RegistrationActionsTest
```

**Description :** vérifie les actions de domaine après alignement de signature `CancelRegistration($registration, $actor, $reason)`.  
**Résultat :** `PASS — 6 passed (14 assertions)`.

### 7. Formatage et analyse statique

```bash
docker compose exec -T -w /var/www php ./vendor/bin/pint
docker compose exec -T -w /var/www php ./vendor/bin/phpstan analyse --memory-limit=512M
```

**Description :** normalise le style et valide l'analyse statique Larastan.  
**Résultat :** Pint `PASS` (styles corrigés), PHPStan `PASS — [OK] No errors`.

### 8. Vérifications routes / planification

```bash
docker compose exec -T -w /var/www php php artisan route:list --path=api/v1
docker compose exec -T -w /var/www php php artisan schedule:list
```

**Description :** confirme l'exposition des routes d'inscription et la planification de la réconciliation.  
**Résultat observé :**
- Routes présentes : `POST /api/v1/events/{event}/registrations`, `GET /api/v1/events/{event}/registrations`, `GET /api/v1/events/{event}/registrations/export`, `GET /api/v1/me/registrations`, `DELETE /api/v1/registrations/{registration}`.
- Scheduler : `php artisan events:reconcile-capacity` planifié quotidiennement (`0 3 * * *`, next run affiché).

### 9. Suite complète de tests

```bash
docker compose exec -T -w /var/www php php artisan test
```

**Description :** vérifie la non-régression globale.  
**Résultat :** `PASS — 99 passed (462 assertions)`.

---

## 2. Fichiers principaux (Phase 6)

- `app/Actions/RegisterParticipant.php`
- `app/Actions/CancelRegistration.php`
- `app/Actions/ReconcileCapacity.php`
- `app/Jobs/ReconcileEventCapacityJob.php`
- `app/Console/Commands/ReconcileEventCapacityCommand.php`
- `app/Http/Controllers/Api/V1/RegistrationController.php`
- `app/Http/Requests/Api/V1/RegisterRequest.php`
- `app/Http/Requests/Api/V1/CancelRegistrationRequest.php`
- `app/Http/Resources/Api/V1/RegistrationResource.php`
- `app/Http/Resources/Api/V1/RegistrationCollection.php`
- `routes/api/v1.php`
- `routes/console.php`
- `bootstrap/app.php`
- `tests/Feature/Api/V1/RegistrationApiTest.php`
- `tests/Feature/Api/V1/RegistrationConcurrencyTest.php`
- `tests/Unit/Actions/RegistrationActionsTest.php` (adapté à la nouvelle signature d'annulation)
- `tests/Unit/Actions/CoverageActionsTest.php` (adapté à la nouvelle signature d'inscription)
- `docs/phase6-commands.md`

## 3. Validation / DoD (preuves)

- Test de concurrence capacité=1 : **20 runs / 20 OK** (1 confirmé, `reserved_count=1` à chaque run).
- Conflits métier en `409` JSON:API : doublon, complet, deadline dépassée, annulation impossible sur événement terminé (hors admin).
- Export CSV streamé avec en-têtes français et protection anti-injection de formule.
- Réconciliation capacité planifiée quotidiennement (`schedule:list`).
- Suite complète verte : `99 passed (462 assertions)`.
- Analyse statique verte : PHPStan/Larastan sans erreur.

## 4. Notes

- Le test de concurrence utilise des processus PHP séparés + SQLite fichier (dans le conteneur) pour exercer réellement le verrouillage transactionnel.
- Aucun commit ni push n'a été effectué.
