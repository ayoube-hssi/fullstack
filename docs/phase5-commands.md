# Phase 5 — Journal des commandes exécutées

**Date :** 2026-12-04 (session de travail)  
**Branche :** `hssi`  
**Répertoire de travail :** `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack`  
**Shell :** PowerShell (Windows), commandes Laravel/Composer/Pint/PHPStan/PHPUnit exécutées dans le conteneur Docker `php`  
**Objectif (ROADMAP §8, Phase 5) :** exposer l'API CRUD des événements (création, lecture, mise à jour brouillon, publication, annulation, suppression logique), avec filtres/pagination JSON:API, upload de couverture privée et tests de bout en bout.

> Ce fichier liste les commandes exécutées pendant la Phase 5, avec leur description et le résultat observé. Aucun commit ni push n'a été effectué.

---

## 1. Commandes exécutées

### 1. Vérification de l'environnement Docker

```bash
docker compose ps --status running
```

**Description :** vérifie que les services requis sont démarrés avant toute commande Artisan/Composer.  
**Résultat :** `events-php`, `events-node`, `events-mysql`, `events-redis` et `events-mailpit` sont actifs.

### 2. Nettoyage d'un artefact de scaffolding

```bash
Remove-Item -Recurse -Force backend/tests/Feature/Feature
```

**Description :** supprime le répertoire `tests/Feature/Feature/` créé par erreur lors d'une génération précédente.  
**Résultat :** répertoire supprimé ; les tests Phase 5 sont placés sous `tests/Feature/Api/V1/`.

### 3. Génération du squelette Phase 5

```bash
docker compose exec -T -w /var/www php php artisan make:controller Api/V1/EventController --api
docker compose exec -T -w /var/www php php artisan make:request Api/V1/StoreEventRequest
docker compose exec -T -w /var/www php php artisan make:request Api/V1/UpdateEventRequest
docker compose exec -T -w /var/www php php artisan make:request Api/V1/PublishEventRequest
docker compose exec -T -w /var/www php php artisan make:resource Api/V1/EventCollection
docker compose exec -T -w /var/www php php artisan make:middleware EnsureEmailIsVerified
docker compose exec -T -w /var/www php php artisan make:test Api/V1/EventApiTest
docker compose exec -T -w /var/www php php artisan make:test Api/V1/EventFilterTest
docker compose exec -T -w /var/www php php artisan make:test Api/V1/EventAuthorizationTest
```

**Description :** génère le contrôleur API, les Form Requests, la collection de ressources, le middleware de vérification d'e-mail et les squelettes de tests feature.  
**Résultat :** fichiers créés ; le contenu a ensuite été implémenté manuellement pour respecter le contrat JSON:API et les règles métier.

### 4. Vérification des routes événements

```bash
docker compose exec -T -w /var/www php php artisan route:list --path=api/v1/events -v
```

**Description :** confirme que les 7 routes événements sont enregistrées avec les bons middlewares.  
**Résultat observé :**

- `GET|HEAD api/v1/events` → `EventController@index` (`api`)
- `POST api/v1/events` → `EventController@store` (`api`, `auth:sanctum`, `verified`)
- `GET|HEAD api/v1/events/{event:slug}` → `EventController@show` (`api`)
- `PATCH api/v1/events/{event}` → `EventController@update` (`api`, `auth:sanctum`, `verified`)
- `DELETE api/v1/events/{event}` → `EventController@destroy` (`api`, `auth:sanctum`, `verified`)
- `POST api/v1/events/{event}/publish` → `EventController@publish` (`api`, `auth:sanctum`, `verified`)
- `POST api/v1/events/{event}/cancel` → `EventController@cancel` (`api`, `auth:sanctum`, `verified`)

### 5. Tests feature ciblés (Phase 5)

```bash
docker compose exec -T -w /var/www php php artisan test tests/Feature/Api/V1/EventApiTest.php tests/Feature/Api/V1/EventFilterTest.php tests/Feature/Api/V1/EventAuthorizationTest.php
```

**Description :** exécute les tests Phase 5 pendant l'implémentation.  
**Résultat observé :** `PASS`, `30 passed (112 assertions)`.

Couverture vérifiée :
- création d'un brouillon par un organisateur (`201`) ;
- validation française (`422`, `source.pointer`) ;
- publication puis annulation ;
- transition illégale → `409` ;
- slug unique à la modification du titre + slug stable sinon ;
- upload de couverture sur disque `private` + URL signée ;
- refus MIME couverture ;
- fiche publique avec `include=organizer,category` et `404` sur brouillon ;
- liste publique filtrée (`q`, `category`, `from`, `to`, `status`, tri, `per_page`, `page`, fieldset sparse, `included` dédupliqué) ;
- absence de N+1 sur la sérialisation des includes ;
- autorisations (invité `401`, participant `403`, e-mail non vérifié `403`, non-propriétaire `403`, admin autorisé).

### 6. Suite de tests complète

```bash
docker compose exec -T -w /var/www php php artisan test
```

**Description :** vérifie la non-régression de l'ensemble du backend.  
**Résultat observé :** `88 passed (368 assertions)`, durée `57.16s`.

### 7. Formatage PHP (Pint)

```bash
docker compose exec -T -w /var/www php ./vendor/bin/pint --test
docker compose exec -T -w /var/www php ./vendor/bin/pint
docker compose exec -T -w /var/www php ./vendor/bin/pint --test
```

**Description :** contrôle puis applique le style Laravel Pint.  
**Résultat observé :** premier contrôle en échec sur 2 fichiers (`EnsureEmailIsVerified.php`, `EventAuthorizationTest.php`, règles `single_quote`/`unary_operator_spaces`) ; correction automatique par Pint ; contrôle final `PASS` (`112 files`).

### 8. Analyse statique (Larastan)

```bash
docker compose exec -T -w /var/www php ./vendor/bin/phpstan analyse --memory-limit=512M
```

**Description :** analyse statique niveau maximal configuré par le projet. La limite mémoire est relevée à `512M` (le défaut 128M est insuffisant sur ce projet).  
**Résultat observé :** `[OK] No errors`.

### 9. Vérification finale des routes API

```bash
docker compose exec -T -w /var/www php php artisan route:list --path=api/v1
```

**Description :** vérifie l'ensemble des routes API exposées (Fortify + profil + événements + administration).  
**Résultat observé :** `31` routes listées, dont les 7 routes événements de la Phase 5.

---

## 2. Fichiers créés/modifiés (Phase 5)

### Code applicatif

- `app/Http/Controllers/Api/V1/EventController.php` — CRUD, publication/annulation, upload couverture privée.
- `app/Http/Requests/Api/V1/StoreEventRequest.php` — validation de création.
- `app/Http/Requests/Api/V1/UpdateEventRequest.php` — validation partielle (PATCH) avec fusion des dates existantes.
- `app/Http/Requests/Api/V1/PublishEventRequest.php` — autorisation de publication.
- `app/Http/Resources/Api/V1/EventResource.php` — ressource JSON:API, relations, includes, sparse fieldset, URL signée.
- `app/Http/Resources/Api/V1/EventCollection.php` — `meta.pagination` et `included` dédupliqué.
- `app/Http/Middleware/EnsureEmailIsVerified.php` — refus JSON 403 pour compte non vérifié.
- `app/Data/EventFilterData.php` — parsing des filtres `q/category/from/to/status/per_page/include/sort`.
- `app/Repositories/EloquentEventRepository.php` — filtres, tri whitelisté, eager loading conditionnel anti-N+1.
- `app/Actions/TransitionEventStatus.php` — transition invalide → `ValidationException` HTTP 409.
- `app/Policies/EventPolicy.php` — règle R8 (événement passé gelé pour l'organisateur, admin autorisé).
- `routes/api/v1.php` — routes événements publiques et protégées.
- `bootstrap/app.php` — alias middleware `verified` + rendu JSON 409/422.
- `config/filesystems.php` — disque `private` (`/storage/private`).

### Tests

- `tests/Feature/Api/V1/EventApiTest.php`
- `tests/Feature/Api/V1/EventFilterTest.php`
- `tests/Feature/Api/V1/EventAuthorizationTest.php`

### Documentation

- `docs/api.md` — contrat API v1 (événements + conventions JSON:API).
- `docs/phase5-commands.md` — ce journal.

---

## 3. Résultats de validation

| Contrôle | Résultat |
|---|---|
| `php artisan test` (suite complète) | PASS — 88 tests, 368 assertions |
| `./vendor/bin/pint --test` | PASS — 112 files |
| `./vendor/bin/phpstan analyse --memory-limit=512M` | PASS — no errors |
| `php artisan route:list --path=api/v1` | PASS — 31 routes (7 événements) |

---

## 4. Notes

- Les commandes Artisan/Composer/Pint/PHPStan/PHPUnit ont été exécutées dans Docker (`docker compose exec -T -w /var/www php ...`).
- Le disque `private` stocke les couvertures sous `storage/app/private/events/` ; l'URL exposée est une URL signée temporaire.
- La liste publique n'expose jamais les brouillons (`status=draft` renvoie une page vide).
- Aucun commit ni push n'a été effectué.
