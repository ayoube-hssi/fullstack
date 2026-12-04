# Phase 3 — Journal des commandes exécutées

**Date :** 2026-12-03  
**Branche :** `hssi`  
**Répertoire de travail :** `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack`  
**Shell :** PowerShell (Windows), commandes Laravel/Composer/PHPStan/PHPUnit exécutées dans le conteneur Docker `php`  
**Objectif (ROADMAP §8, Phase 3) :** mettre en place le socle métier avant les endpoints : enums, DTO, contrats, Actions, Policies, Resources et tests unitaires.

> Ce fichier liste les commandes réellement exécutées pendant la Phase 3, avec leur description et le résultat observé. Les chemins de fichiers sont relatifs à la racine du dépôt.

---

## 1. Commandes exécutées

### 1. Vérification de l'environnement Docker

```bash
docker compose ps --status running
```

**Description :** vérifie que les services requis sont démarrés avant toute commande Artisan/Composer.  
**Résultat :** `events-php`, `events-node`, `events-mysql`, `events-redis`, `events-mailpit` sont `Up` (MySQL et Mailpit `healthy`).

### 2. Installation de Larastan

```bash
docker compose exec -T -w /var/www php composer require --dev larastan/larastan:^3.0 --no-interaction
```

**Description :** installe Larastan (PHPStan pour Laravel) afin de satisfaire la DoD Phase 3 (« Pint et Larastan passent sans erreur »).  
**Résultat :** `larastan/larastan v3.15.0` installé, autoload régénéré, `package:discover` exécuté, aucune vulnérabilité signalée.

### 3. Création de la structure de dossiers

```powershell
New-Item -ItemType Directory -Force -Path backend/app/Enums, backend/app/Data, backend/app/Actions, backend/app/Contracts, backend/app/Repositories, backend/app/Policies, backend/app/Http/Resources/Api/V1, backend/tests/Unit/Enums, backend/tests/Unit/Actions | Out-Null
```

**Description :** crée les dossiers nécessaires aux couches Phase 3.  
**Résultat :** dossiers créés.

### 4. Création des enums

**Fichiers créés :**

- `backend/app/Enums/EventStatus.php`
- `backend/app/Enums/RegistrationStatus.php`

**Description :** définit les statuts métier en PHP `enum` avec `transitionAllowedTo()`, `canTransitionTo()` et `label()` en français.

**Résultat :**

- `EventStatus` : `draft → published|cancelled`, `published → cancelled|completed`, `cancelled/completed` terminaux.
- `RegistrationStatus` : `confirmed → cancelled`, `cancelled → confirmed`, `waitlisted → confirmed|cancelled`.

### 5. Mise à jour des modèles pour les enums

**Fichiers modifiés :**

- `backend/app/Models/Event.php`
- `backend/app/Models/Registration.php`

**Description :** ajoute le cast `status => Enum::class`, importe les enums et ajoute des PHPDoc `@property` pour aider Larastan.

**Résultat :** les statuts sont typés dans le code métier ; les Resources/Actions utilisent directement les enums.

### 6. Création des DTO readonly

**Fichiers créés :**

- `backend/app/Data/EventData.php`
- `backend/app/Data/EventFilterData.php`

**Description :** implémente les DTO readonly demandés.

**Résultat :**

- `EventData::fromRequest()` / `fromArray()` / `toAttributes()` pour normaliser les attributs d'événement.
- `EventFilterData::fromRequest()` pour normaliser recherche, statut, catégorie, organisateur, dates, disponibilité, `include` et pagination.

### 7. Création des contrats et implémentations

**Fichiers créés :**

- `backend/app/Contracts/EventRepositoryInterface.php`
- `backend/app/Contracts/CapacityStrategyInterface.php`
- `backend/app/Repositories/EloquentEventRepository.php`
- `backend/app/Support/FixedCapacityStrategy.php`

**Description :** sépare les contrats de leurs implémentations.

**Résultat :**

- `EventRepositoryInterface` expose `paginate()`, `findById()`, `findBySlug()`.
- `EloquentEventRepository` applique les filtres, l'eager loading conditionnel (`organizer`, `category`) et la pagination.
- `CapacityStrategyInterface` / `FixedCapacityStrategy` encapsulent la règle de capacité.

### 8. Enregistrement des bindings

**Fichier modifié :** `backend/app/Providers/AppServiceProvider.php`

**Description :** lie les interfaces à leurs implémentations dans le conteneur Laravel.

**Résultat :**

```php
$this->app->bind(EventRepositoryInterface::class, EloquentEventRepository::class);
$this->app->bind(CapacityStrategyInterface::class, FixedCapacityStrategy::class);
```

### 9. Création des Actions métier

**Fichiers créés :**

- `backend/app/Actions/CreateEvent.php`
- `backend/app/Actions/UpdateEvent.php`
- `backend/app/Actions/TransitionEventStatus.php`
- `backend/app/Actions/PublishEvent.php`
- `backend/app/Actions/CancelEvent.php`
- `backend/app/Actions/RegisterParticipant.php`
- `backend/app/Actions/CancelRegistration.php`
- `backend/app/Actions/ReconcileCapacity.php`

**Description :** implémente les Actions invokables de la Phase 3.

**Résultat :**

- `CreateEvent` : génère un slug unique, force `reserved_count = 0`.
- `UpdateEvent` : refuse la modification hors brouillon, régénère le slug si le titre change.
- `TransitionEventStatus` : applique la machine à états ; transitions illégales → `ValidationException`.
- `PublishEvent` / `CancelEvent` : délèguent à `TransitionEventStatus`.
- `RegisterParticipant` : transaction + `lockForUpdate()`, vérifie événement publié, deadline, doublon confirmé, capacité ; réactive une inscription annulée.
- `CancelRegistration` : transaction + `lockForUpdate()`, refuse si événement terminé, décrémente `reserved_count`.
- `ReconcileCapacity` : recalcule `reserved_count` à partir des inscriptions confirmées.

### 10. Création des Policies

**Fichiers créés :**

- `backend/app/Policies/EventPolicy.php`
- `backend/app/Policies/RegistrationPolicy.php`
- `backend/app/Policies/UserPolicy.php`

**Description :** crée les policies demandées avec refus par défaut.

**Résultat :**

- `EventPolicy` : `viewAny`, `view`, `create`, `update`, `delete`, `publish`, `manageRegistrations`.
- `RegistrationPolicy` : `view`, `cancel`.
- `UserPolicy` : `manage`.
- Les méthodes sensibles retournent `false` par défaut (règles réelles en Phase 4).

### 11. Création et enregistrement du provider d'autorisation

```bash
docker compose exec -T -w /var/www php php artisan make:provider AuthServiceProvider --no-interaction
```

**Description :** génère le provider d'autorisation.  
**Résultat :** `app/Providers/AuthServiceProvider.php` créé et enregistré dans `bootstrap/providers.php`.

**Fichiers modifiés :**

- `backend/app/Providers/AuthServiceProvider.php`
- `backend/bootstrap/providers.php`

**Résultat :** `$policies` mappe `Event`, `Registration`, `User` vers leurs policies ; `registerPolicies()` est appelé dans `boot()`.

### 12. Création des Resources JSON:API

**Fichiers créés :**

- `backend/app/Http/Resources/Api/V1/UserResource.php`
- `backend/app/Http/Resources/Api/V1/EventResource.php`
- `backend/app/Http/Resources/Api/V1/RegistrationResource.php`

**Description :** prépare la sérialisation JSON:API des entités métier.

**Résultat :**

- `type` / `id` / `attributes` présents.
- Relations conditionnelles (`organizer`, `category`, `event`, `user`) via `relationLoaded()`.
- `included` ajouté seulement quand des relations sont chargées.

### 13. Écriture des tests unitaires

**Fichiers créés :**

- `backend/tests/Unit/Enums/EventStatusTest.php`
- `backend/tests/Unit/Enums/RegistrationStatusTest.php`
- `backend/tests/Unit/Actions/EventActionsTest.php`
- `backend/tests/Unit/Actions/RegistrationActionsTest.php`
- `backend/tests/Unit/Actions/CoverageActionsTest.php`

**Description :** couvre la machine à états, les Actions et les cas métier critiques sans appel HTTP.

**Résultat :** tests pour transitions légales/illégales, labels français, slug unique, update brouillon uniquement, inscription, doublon, réactivation, capacité, annulation et réconciliation.

### 14. Formatage avec Pint

```bash
docker compose exec -T -w /var/www php ./vendor/bin/pint --test
docker compose exec -T -w /var/www php ./vendor/bin/pint
docker compose exec -T -w /var/www php ./vendor/bin/pint --test
```

**Description :** vérifie puis applique le style Laravel.  
**Résultat :** premier passage `FAIL` (3 fichiers), correction automatique, passage final `PASS — 79 files`.

### 15. Tests unitaires

```bash
docker compose exec -T -w /var/www php php artisan test --testsuite=Unit
```

**Description :** exécute les tests unitaires Phase 3.  
**Résultat initial :** `22 passed (42 assertions)`.  
**Après ajout des tests de couverture :** inclus dans la suite complète (`34 passed` au total).

### 16. Tests complets

```bash
docker compose exec -T -w /var/www php php artisan test
```

**Description :** vérifie la non-régression de l'existant.  
**Résultat :** `34 passed (130 assertions)`.

### 17. Configuration et exécution de Larastan

**Fichier créé :** `backend/phpstan.neon`

```neon
includes:
    - vendor/larastan/larastan/extension.neon

parameters:
    paths:
        - app
        - tests/Unit/Enums
        - tests/Unit/Actions
    level: 5
    tmpDir: storage/framework/cache/phpstan
```

**Commandes :**

```bash
docker compose exec -T -w /var/www php mkdir -p storage/framework/cache/phpstan
docker compose exec -T -w /var/www php ./vendor/bin/phpstan analyse --memory-limit=512M
```

**Description :** analyse statique avec Larastan.  
**Résultat initial :** `24 errors` (enums castés, PHPDoc manquants, types nullsafe).  
**Corrections :** ajout de `@property` sur `Event`/`Registration`, simplification des vérifications de statut, correction des types dans les Resources et l'Action d'inscription.  
**Résultat final :**

```text
[OK] No errors
```

### 18. Vérification de la couverture (Actions + Enums)

**Constat :** aucun driver de couverture n'était disponible dans l'image PHP (`pcov`/`xdebug` absents).

**Commandes :**

```bash
docker compose exec -T -w /var/www php sh -lc "apt-get update && apt-get install -y --no-install-recommends \$PHPIZE_DEPS && pecl install pcov && docker-php-ext-enable pcov"
docker compose exec -T -w /var/www php sh -lc "php -dpcov.enabled=1 ./vendor/bin/phpunit --testsuite=Unit --coverage-clover=/tmp/cov.xml --coverage-filter=app/Actions --coverage-filter=app/Enums >/tmp/cov.txt"
```

**Description :** installe temporairement PCOV dans le conteneur en cours d'exécution pour mesurer la couverture ciblée DoD.  
**Résultat :** PCOV `1.0.12` installé dans le conteneur (pas de modification de l'image/Dockerfile du dépôt).

**Rapport ciblé :**

```text
Actions/CancelEvent.php          methods 2/2  stmts 2/2
Actions/CancelRegistration.php   methods 1/1  stmts 20/20
Actions/CreateEvent.php          methods 2/2  stmts 12/12
Actions/PublishEvent.php         methods 2/2  stmts 2/2
Actions/ReconcileCapacity.php    methods 0/1  stmts 17/18
Actions/RegisterParticipant.php  methods 2/2  stmts 45/45
Actions/TransitionEventStatus.php methods 1/1 stmts 12/12
Actions/UpdateEvent.php          methods 1/2  stmts 16/18
Enums/EventStatus.php            methods 3/3  stmts 13/13
Enums/RegistrationStatus.php     methods 2/3  stmts 10/11
TOTAL methods 16/19 stmts 149/153
method %: 84.21
stmt %: 97.39
```

### 19. Nettoyage temporaire

```bash
docker compose exec -T -w /var/www php sh -lc "rm -f /tmp/cov.xml /tmp/cov.txt"
```

**Description :** supprime les artefacts temporaires de couverture dans le conteneur.  
**Résultat :** fichiers supprimés.

### 20. Vérification Git

```bash
git status --short --branch
```

**Description :** vérifie l'état des modifications Phase 3.  
**Résultat :** modifications et nouveaux fichiers Phase 3 présents (Actions, Contracts, Data, Enums, Policies, Resources, Repositories, Support, tests, phpstan, composer).

---

## 2. Fichiers créés ou modifiés

| Fichier | Rôle |
|---|---|
| `backend/app/Enums/EventStatus.php` | Enum des statuts d'événement, transitions et labels français. |
| `backend/app/Enums/RegistrationStatus.php` | Enum des statuts d'inscription, transitions et labels français. |
| `backend/app/Data/EventData.php` | DTO readonly pour créer/modifier un événement. |
| `backend/app/Data/EventFilterData.php` | DTO readonly pour les filtres de listing. |
| `backend/app/Contracts/EventRepositoryInterface.php` | Contrat de lecture des événements. |
| `backend/app/Contracts/CapacityStrategyInterface.php` | Contrat de stratégie de capacité. |
| `backend/app/Repositories/EloquentEventRepository.php` | Implémentation Eloquent du repository d'événements. |
| `backend/app/Support/FixedCapacityStrategy.php` | Stratégie de capacité fixe. |
| `backend/app/Actions/CreateEvent.php` | Création d'événement et génération de slug. |
| `backend/app/Actions/UpdateEvent.php` | Mise à jour d'un brouillon. |
| `backend/app/Actions/TransitionEventStatus.php` | Machine à états des événements. |
| `backend/app/Actions/PublishEvent.php` | Publication d'un événement. |
| `backend/app/Actions/CancelEvent.php` | Annulation d'un événement. |
| `backend/app/Actions/RegisterParticipant.php` | Inscription transactionnelle avec verrou. |
| `backend/app/Actions/CancelRegistration.php` | Annulation transactionnelle d'inscription. |
| `backend/app/Actions/ReconcileCapacity.php` | Réconciliation de `reserved_count`. |
| `backend/app/Policies/EventPolicy.php` | Policy événement (refus par défaut). |
| `backend/app/Policies/RegistrationPolicy.php` | Policy inscription (refus par défaut). |
| `backend/app/Policies/UserPolicy.php` | Policy utilisateur/admin (refus par défaut). |
| `backend/app/Providers/AuthServiceProvider.php` | Enregistrement des policies. |
| `backend/app/Providers/AppServiceProvider.php` | Bindings repository/capacité. |
| `backend/bootstrap/providers.php` | Enregistrement de `AuthServiceProvider`. |
| `backend/app/Http/Resources/Api/V1/EventResource.php` | Resource JSON:API événement. |
| `backend/app/Http/Resources/Api/V1/RegistrationResource.php` | Resource JSON:API inscription. |
| `backend/app/Http/Resources/Api/V1/UserResource.php` | Resource JSON:API utilisateur. |
| `backend/app/Models/Event.php` | Cast enum + PHPDoc. |
| `backend/app/Models/Registration.php` | Cast enum + PHPDoc. |
| `backend/phpstan.neon` | Configuration Larastan. |
| `backend/composer.json`, `backend/composer.lock` | Dépendance Larastan. |
| `backend/tests/Unit/Enums/*.php` | Tests unitaires enums. |
| `backend/tests/Unit/Actions/*.php` | Tests unitaires Actions. |
| `docs/phase3-commands.md` | Ce journal. |

---

## 3. Definition of Done (Phase 3)

| Critère DoD (ROADMAP §8) | État | Preuve |
|---|---|---|
| Enums `EventStatus` / `RegistrationStatus` avec transitions et labels français | ✅ | `backend/app/Enums/*`, tests `tests/Unit/Enums/*`. |
| DTO readonly `EventData::fromRequest()` et `EventFilterData::fromRequest()` | ✅ | `backend/app/Data/EventData.php`, `EventFilterData.php`. |
| Bindings repository/capacity dans le conteneur | ✅ | `AppServiceProvider::register()` lie les interfaces aux implémentations. |
| Actions invokables métier présentes | ✅ | 8 Actions dans `backend/app/Actions/`. |
| Policies enregistrées avec refus par défaut | ✅ | `EventPolicy`, `RegistrationPolicy`, `UserPolicy`, `AuthServiceProvider`, `bootstrap/providers.php`. |
| Resources JSON:API présentes | ✅ | `EventResource`, `RegistrationResource`, `UserResource`. |
| Tests unitaires Actions/enums (sans HTTP) | ✅ | `php artisan test --testsuite=Unit` et suite complète `34 passed (130 assertions)`. |
| Couverture ≥ 80 % sur `app/Actions` et `app/Enums` | ✅ | Clover ciblé PCOV : `84.21%` méthodes, `97.39%` lignes. |
| Aucune logique métier dans un contrôleur | ✅ | Aucun contrôleur métier modifié ; logique dans Actions/Enums/Support. |
| Pint passe | ✅ | `./vendor/bin/pint --test` → `PASS 79 files`. |
| Larastan passe sans erreur | ✅ | `./vendor/bin/phpstan analyse --memory-limit=512M` → `[OK] No errors`. |

---

## 4. Notes et écarts

| Point | Observation | Action / décision |
|---|---|---|
| Docker indisponible au début de la reprise | La commande `docker compose` échouait avec `dockerDesktopLinuxEngine` introuvable. | Attente de la reprise utilisateur ; vérification `docker compose ps` avant de continuer. |
| Couverture non disponible par défaut | L'image PHP n'avait ni PCOV ni Xdebug. | Installation temporaire de PCOV dans le conteneur pour mesurer la DoD ; pas de changement commité dans l'image. |
| Larastan strict sur les enums castés | Les casts Eloquent vers enums généraient des faux positifs/type noise. | Ajout de PHPDoc `@property` sur les modèles et simplification des checks dans Actions/Resources. |
| `ReconcileCapacity` / `UpdateEvent` partiellement couverts en méthodes | Couverture lignes élevée mais certaines méthodes non comptées à 100% par X/Y de méthodes. | Couverture totale Actions+Enums au-dessus du seuil DoD (84.21% méthodes, 97.39% lignes). |
| Policies refusent par défaut | Phase 4 introduira les rôles/permissions réels. | `AuthServiceProvider` contient un hook `Gate::before` neutre, prêt pour la Phase 4. |
