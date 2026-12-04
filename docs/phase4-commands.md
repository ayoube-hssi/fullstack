# Phase 4 — Journal des commandes exécutées

**Date :** 2026-12-04  
**Branche :** `hssi`  
**Répertoire de travail :** `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack`  
**Shell :** PowerShell (Windows), commandes Laravel/Composer/PHPStan/PHPUnit exécutées dans le conteneur Docker `php`  
**Objectif (ROADMAP §8, Phase 4) :** fournir une authentification complète et sécurisée (Fortify + Sanctum), des rôles et permissions Spatie, des routes d'administration protégées et des tests de bout en bout.

> Ce fichier liste les commandes réellement exécutées pendant la Phase 4, avec leur description et le résultat observé. Les chemins de fichiers sont relatifs à la racine du dépôt.

---

## 1. Commandes exécutées

### 1. Vérification de l'environnement Docker

```bash
docker compose ps --status running
```

**Description :** vérifie que les services requis sont démarrés avant toute commande Artisan/Composer.  
**Résultat :** `events-php`, `events-node`, `events-mysql`, `events-redis` et `events-mailpit` sont `Up` (MySQL et Mailpit `healthy`).

### 2. Installation de Laravel Fortify

```bash
docker compose exec -T -w /var/www php composer require laravel/fortify --no-interaction
```

**Description :** installe Fortify, package officiel d'authentification headless (ROADMAP §4.3).  
**Résultat :** `laravel/fortify v1.44.0` installé ; contrainte normalisée en `^1.44` dans `composer.json`.

### 3. Installation de Spatie Laravel Permission

```bash
docker compose exec -T -w /var/www php composer require spatie/laravel-permission --no-interaction
```

**Description :** installe la gestion des rôles et permissions.  
**Résultat :** `spatie/laravel-permission 8.5.2` installé ; contrainte `^8.5` ; autoload régénéré et `package:discover` exécuté.

### 4. Mise à jour du verrou de dépendances

```bash
docker compose exec -T -w /var/www php composer update --no-interaction
```

**Description :** résout et verrouille les nouvelles dépendances avec le reste de la chaîne Laravel 13.  
**Résultat :** `composer.lock` mis à jour, aucune vulnérabilité signalée.

### 5. Installation des ressources Fortify

```bash
docker compose exec -T -w /var/www php php artisan fortify:install
```

**Description :** publie la configuration et génère les Actions d'authentification.  
**Résultat :**

- `app/Actions/Fortify/CreateNewUser.php`, `PasswordValidationRules.php`, `ResetUserPassword.php`, `UpdateUserPassword.php`, `UpdateUserProfileInformation.php`
- `app/Providers/FortifyServiceProvider.php`
- `config/fortify.php`
- migration `2026_12_04_195730_add_two_factor_columns_to_users_table.php`
- migration `2026_12_04_195731_create_passkeys_table.php`

### 6. Publication de la configuration Spatie

```bash
docker compose exec -T -w /var/www php php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --no-interaction
```

**Description :** publie la configuration et la migration des tables de rôles/permissions.  
**Résultat :** `config/permission.php` et `database/migrations/2026_12_04_195743_create_permission_tables.php` créés.

### 7. Exécution des migrations

```bash
docker compose exec -T -w /var/www php php artisan migrate
```

**Description :** applique les colonnes 2FA, la table des passkeys et les tables Spatie sur MySQL.  
**Résultat :** migrations `add_two_factor_columns_to_users_table`, `create_passkeys_table` et `create_permission_tables` exécutées.  
**Nettoyage :** une migration 2FA générée manuellement en doublon a été supprimée, car celle de Fortify ajoutait déjà `two_factor_secret`, `two_factor_recovery_codes` et `two_factor_confirmed_at`.

### 8. Configuration de Fortify

**Fichier modifié :** `backend/config/fortify.php`

**Description :** adapte Fortify au contrat API de la ROADMAP.  
**Résultat :**

- préfixe `api/v1`, `home` vers `FRONTEND_URL`, vues désactivées ;
- fonctionnalités activées : inscription, réinitialisation, vérification e-mail, profil, mot de passe, 2FA ;
- 2FA avec `confirm => true` et `confirmPassword => true` ;
- middleware `web` + `ThrottlePasswordReset` pour le throttle personnalisé de `/forgot-password`.

### 9. Configuration du modèle utilisateur

**Fichier modifié :** `backend/app/Models/User.php`

**Description :** branche les traits et contrats nécessaires à l'authentification.  
**Résultat :**

- `implements MustVerifyEmail` ;
- traits `HasRoles` (Spatie) et `TwoFactorAuthenticatable` (Fortify) ;
- casts `two_factor_confirmed_at` en datetime ;
- champs 2FA masqués (`two_factor_secret`, `two_factor_recovery_codes`) ;
- PHPDoc complet pour Larastan.

### 10. Politique de mot de passe et rôle par défaut

**Fichiers modifiés :**

- `backend/app/Actions/Fortify/PasswordValidationRules.php`
- `backend/app/Actions/Fortify/CreateNewUser.php`

**Description :** applique la politique ROADMAP §4.3 à l'inscription.  
**Résultat :**

- mot de passe : `Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()` + confirmation ;
- validation `name` / `email` / `password` ;
- attribution automatique du rôle `participant` à chaque compte auto-inscrit.

### 11. Seeder des rôles et permissions

**Fichier créé :** `backend/database/seeders/RoleAndPermissionSeeder.php`  
**Fichier modifié :** `backend/database/seeders/DatabaseSeeder.php`

**Description :** crée les rôles et permissions de la ROADMAP, puis les attribue aux comptes de démonstration.  
**Résultat :**

- rôles : `admin`, `organisateur`, `participant` ;
- permissions : `events.create`, `events.update`, `events.publish`, `events.delete`, `registrations.read`, `registrations.manage`, `users.manage` ;
- `admin` et `organisateur` reçoivent leurs permissions explicites ; `participant` n'en reçoit aucune ;
- l'admin de démo reçoit `admin`, les organisateurs de démo reçoivent `organisateur`, les autres utilisateurs sans rôle reçoivent `participant` ;
- `DatabaseSeeder` appelle `RoleAndPermissionSeeder` en fin de jeu de données.

### 12. Middlewares d'autorisation

**Fichiers créés :**

- `backend/app/Http/Middleware/EnsureUserHasRole.php`
- `backend/app/Http/Middleware/EnsureTwoFactorIsConfirmed.php`
- `backend/app/Http/Middleware/ThrottlePasswordReset.php`

**Description :** ajoute les contrôles d'accès et le throttle manquant de Fortify.  
**Résultat :**

- alias `role` : accepte `role:admin` et `role:admin|organisateur`, renvoie 401/403 selon le cas ;
- alias `two-factor` : bloque un admin dont `two_factor_confirmed_at` est nul avec un 403 JSON:API ;
- `ThrottlePasswordReset` : 5 requêtes/minute par e-mail + IP sur `password.email`, puis `429` avec `Retry-After`.

### 13. Enregistrement des middlewares et du rendu JSON:API

**Fichiers modifiés :**

- `backend/bootstrap/app.php`
- `backend/bootstrap/providers.php`

**Description :** enregistre les alias et complète le rendu d'erreurs.  
**Résultat :**

- alias `role` et `two-factor` déclarés ;
- `AuthorizationException` et `AccessDeniedHttpException` rendus en 403 JSON:API ;
- `FortifyServiceProvider` enregistré dans `bootstrap/providers.php`.

### 14. Limiteurs de débit

**Fichiers modifiés :**

- `backend/app/Providers/FortifyServiceProvider.php`
- `backend/app/Providers/AppServiceProvider.php`

**Description :** centralise les limiteurs Fortify.  
**Résultat :**

- `login` : 5/minute par e-mail (transliterated, lowercase) + IP ;
- `two-factor` : 5/minute par session de connexion ;
- doublon du limiteur `login` retiré de `AppServiceProvider` ;
- limiteur `api` conservé à 60/minute, `registration` à 10/heure par IP.

### 15. Contrôleurs et Form Request d'administration

**Fichiers créés :**

- `backend/app/Http/Controllers/Api/V1/MeController.php`
- `backend/app/Http/Controllers/Api/V1/AdminUserController.php`
- `backend/app/Http/Requests/Api/V1/UpdateUserRoleRequest.php`

**Description :** implémente `GET /me` et les routes d'administration.  
**Résultat :**

- `MeController` retourne l'utilisateur courant avec rôles et permissions ;
- `AdminUserController@index` liste les utilisateurs avec recherche, filtre de rôle et pagination plafonnée à 50 ;
- `AdminUserController@updateRole` synchronise le rôle ;
- `UpdateUserRoleRequest` autorise via la policy `UserPolicy@manage` et valide `role` dans `admin,organisateur,participant`.

### 16. Policies reliées aux permissions

**Fichiers modifiés :**

- `backend/app/Policies/EventPolicy.php`
- `backend/app/Policies/RegistrationPolicy.php`
- `backend/app/Policies/UserPolicy.php`
- `backend/app/Providers/AuthServiceProvider.php`

**Description :** remplace le refus systématique de la Phase 3 par les permissions Spatie et la propriété des ressources.  
**Résultat :**

- `EventPolicy` : permissions `events.*` + propriétaire de l'événement (ou admin) ;
- `RegistrationPolicy` : participant propriétaire, admin, ou organisateur de l'événement avec `registrations.read` / `registrations.manage` ;
- `UserPolicy@manage` : permission `users.manage` ;
- suppression du hook `Gate::before` neutre de la Phase 3 : l'admin ne contourne pas les policies, il possède des permissions explicites.

### 17. Resource utilisateur enrichie

**Fichier modifié :** `backend/app/Http/Resources/Api/V1/UserResource.php`

**Description :** expose les informations d'authentification utiles au SPA.  
**Résultat :** ajout de `email_verified_at`, `two_factor_enabled`, `roles` et `permissions` (triées). Les champs sensibles restent masqués par le modèle.

### 18. Routes API

**Fichier modifié :** `backend/routes/api/v1.php`

**Description :** remplace l'ancienne route de test `/user` par le contrat ROADMAP §7.3.  
**Résultat :**

```php
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', MeController::class);
    Route::patch('/me', [ProfileInformationController::class, 'update']);
    Route::put('/me/password', [PasswordController::class, 'update']);
});

Route::middleware(['auth:sanctum', 'role:admin', 'two-factor'])
    ->prefix('admin')
    ->group(function (): void {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole']);
    });
```

### 19. Vérification des routes

```bash
docker compose exec -T -w /var/www php php artisan route:list --path=api/v1
docker compose exec -T -w /var/www php php artisan route:list --path=api/v1/admin -v
docker compose exec -T -w /var/www php php artisan route:list --name=verification
```

**Description :** vérifie le montage Fortify et les middlewares des routes protégées.  
**Résultat :** 24 routes sous `api/v1` (inscription, connexion, déconnexion, mot de passe oublié/réinitialisé, vérification e-mail, 2FA, `/me`, admin). Les routes admin affichent bien `Authenticate:sanctum`, `EnsureUserHasRole:admin` et `EnsureTwoFactorIsConfirmed`.

### 20. Tests feature d'authentification

**Fichiers créés :**

- `backend/tests/Feature/Auth/AuthTestCase.php`
- `backend/tests/Feature/Auth/RegistrationAndVerificationTest.php`
- `backend/tests/Feature/Auth/LoginAndThrottleTest.php`
- `backend/tests/Feature/Auth/PasswordResetTest.php`
- `backend/tests/Feature/Auth/RoleAuthorizationTest.php`
- `backend/tests/Feature/Auth/TwoFactorAuthenticationTest.php`
- `backend/tests/Feature/Api/V1/ApiBootstrapTest.php` (route `/me`)

**Description :** couvre les flux d'authentification et d'autorisation de la Phase 4.  
**Résultat :**

- inscription → rôle `participant`, e-mail de vérification, refus d'un mot de passe faible ;
- vérification e-mail via URL signée ;
- connexion, déconnexion, `/me` authentifié ;
- 401 JSON sans authentification, 403 JSON pour un participant et pour un organisateur sur `/admin/*` ;
- admin avec 2FA confirmée : liste paginée et changement de rôle ;
- admin sans 2FA : 403 JSON explicite ; rôle inconnu : 422 ;
- réinitialisation du mot de passe par token ;
- throttle login 5/minute → 429 ; throttle forgot-password 5/minute → 429 ;
- activation/confirmation 2FA, challenge 2FA à la connexion, code invalide refusé.

### 21. Tests ciblés

```bash
docker compose exec -T -w /var/www php php artisan test tests/Feature/Auth tests/Feature/Api/V1/ApiBootstrapTest.php
```

**Description :** exécute les nouveaux tests avant la suite complète.  
**Résultat :** `24 passed (125 assertions)`.

### 22. Formatage avec Pint

```bash
docker compose exec -T -w /var/www php ./vendor/bin/pint --test
docker compose exec -T -w /var/www php ./vendor/bin/pint
docker compose exec -T -w /var/www php ./vendor/bin/pint --test
```

**Description :** vérifie puis applique le style Laravel.  
**Résultat :** premier passage `FAIL` (4 fichiers : `bootstrap/app.php`, `bootstrap/providers.php`, `config/fortify.php`, `PasswordResetTest.php`), correction automatique, passage final `PASS — 103 files`.

### 23. Analyse statique avec Larastan

```bash
docker compose exec -T -w /var/www php ./vendor/bin/phpstan analyse --memory-limit=512M
```

**Description :** analyse statique avec Larastan niveau 5.  
**Résultat initial :** limite mémoire PHP à 128 Mo dépassée, puis `1 error` (`instanceof.alwaysTrue` dans `UpdateUserProfileInformation`).  
**Correction :** suppression du test `instanceof MustVerifyEmail` devenu toujours vrai.  
**Résultat final :**

```text
[OK] No errors
```

### 24. Suite de tests complète

```bash
docker compose exec -T -w /var/www php php artisan test
```

**Description :** vérifie la non-régression des Phases 1 à 3 et l'intégration des tests Phase 4.  
**Résultat :** `56 passed (249 assertions)`.

### 25. Reconstruction complète de la base et seeders

```bash
docker compose exec -T -w /var/www php php artisan migrate:fresh --seed
```

**Description :** valide les migrations, la configuration Spatie et le seeder sur MySQL.  
**Résultat initial :** `PermissionDoesNotExist` (`events.create`), causé par le cache du `PermissionRegistrar` chargé avant la création des permissions.  
**Correction :** ajout d'un `forgetCachedPermissions()` après la création des permissions dans `RoleAndPermissionSeeder`, avant `syncPermissions()`.  
**Résultat final :** migrations exécutées, seeder terminé : `34 utilisateurs, 5 catégories, 20 événements, 148 inscriptions (admin : admin@evenements.test)`.

### 26. Vérification Git

```bash
git status --short --branch
```

**Description :** vérifie l'état des modifications Phase 4.  
**Résultat :** fichiers Fortify, Spatie, middlewares, contrôleurs, requests, migrations, seeder, policies, resources, routes et tests présents ; branche `hssi`.

---

## 2. Fichiers créés ou modifiés

| Fichier | Rôle |
|---|---|
| `backend/app/Actions/Fortify/CreateNewUser.php` | Inscription avec règle de mot de passe et rôle `participant`. |
| `backend/app/Actions/Fortify/PasswordValidationRules.php` | Politique de mot de passe ROADMAP §4.3. |
| `backend/app/Actions/Fortify/ResetUserPassword.php` | Réinitialisation du mot de passe. |
| `backend/app/Actions/Fortify/UpdateUserPassword.php` | Changement de mot de passe. |
| `backend/app/Actions/Fortify/UpdateUserProfileInformation.php` | Mise à jour du profil et invalidation de la vérification. |
| `backend/app/Providers/FortifyServiceProvider.php` | Actions Fortify et limiteurs `login`, `two-factor`, `passkeys`. |
| `backend/app/Http/Controllers/Api/V1/MeController.php` | Profil courant avec rôles et permissions. |
| `backend/app/Http/Controllers/Api/V1/AdminUserController.php` | Liste des utilisateurs et changement de rôle. |
| `backend/app/Http/Requests/Api/V1/UpdateUserRoleRequest.php` | Autorisation et validation du rôle. |
| `backend/app/Http/Middleware/EnsureUserHasRole.php` | Contrôle de rôle (alias `role`). |
| `backend/app/Http/Middleware/EnsureTwoFactorIsConfirmed.php` | 2FA obligatoire pour les admins. |
| `backend/app/Http/Middleware/ThrottlePasswordReset.php` | Throttle 5/minute de `/forgot-password`. |
| `backend/config/fortify.php` | Configuration Fortify API headless. |
| `backend/config/permission.php` | Configuration Spatie. |
| `backend/database/migrations/2026_12_04_195730_add_two_factor_columns_to_users_table.php` | Colonnes 2FA. |
| `backend/database/migrations/2026_12_04_195731_create_passkeys_table.php` | Table des passkeys générée par Fortify. |
| `backend/database/migrations/2026_12_04_195743_create_permission_tables.php` | Tables Spatie. |
| `backend/database/seeders/RoleAndPermissionSeeder.php` | Rôles, permissions et attribution de démonstration. |
| `backend/database/seeders/DatabaseSeeder.php` | Appel du seeder des rôles. |
| `backend/app/Models/User.php` | `MustVerifyEmail`, `HasRoles`, `TwoFactorAuthenticatable`. |
| `backend/app/Http/Resources/Api/V1/UserResource.php` | Rôles, permissions, vérification et état 2FA. |
| `backend/app/Policies/EventPolicy.php` | Permissions `events.*` et propriété. |
| `backend/app/Policies/RegistrationPolicy.php` | Lecture/annulation selon rôle et propriété. |
| `backend/app/Policies/UserPolicy.php` | Permission `users.manage`. |
| `backend/app/Providers/AppServiceProvider.php` | Retrait du limiteur `login` dupliqué. |
| `backend/app/Providers/AuthServiceProvider.php` | Retrait du hook `Gate::before` neutre. |
| `backend/bootstrap/app.php` | Alias middlewares et rendu 403 JSON:API. |
| `backend/bootstrap/providers.php` | Enregistrement de `FortifyServiceProvider`. |
| `backend/routes/api/v1.php` | Routes `/me` et `/admin/*`. |
| `backend/composer.json`, `backend/composer.lock` | Dépendances Fortify et Spatie. |
| `backend/tests/Feature/Auth/*.php` | Tests feature d'authentification et d'autorisation. |
| `backend/tests/Feature/Api/V1/ApiBootstrapTest.php` | Route protégée mise à jour vers `/me`. |
| `backend/tests/TestCase.php` | `APP_ENV=testing` pour désactiver CSRF en tests. |
| `docs/phase4-commands.md` | Ce journal. |

---

## 3. Definition of Done (Phase 4)

| Critère DoD (ROADMAP §8) | État | Preuve |
|---|---|---|
| Fortify + Sanctum installés et configurés | ✅ | `config/fortify.php`, `FortifyServiceProvider`, routes Fortify sous `api/v1`. |
| Inscription → e-mail vérifié → login → accès protégé | ✅ | `RegistrationAndVerificationTest`, `LoginAndThrottleTest`. |
| Rôle `participant` attribué par défaut | ✅ | `CreateNewUser` + test d'inscription. |
| Rôles et permissions de la ROADMAP | ✅ | `RoleAndPermissionSeeder` ; 3 rôles, 7 permissions explicites. |
| Un participant ne peut pas accéder à `/admin/*` | ✅ | 403 JSON:API testé pour participant et organisateur. |
| Admin sans 2FA bloqué | ✅ | `EnsureTwoFactorIsConfirmed` + test dédié. |
| 2FA admin activable et obligatoire | ✅ | `TwoFactorAuthenticationTest` (activation, confirmation, challenge, code invalide). |
| Reset password fonctionnel | ✅ | `PasswordResetTest` (notification + token + nouveau mot de passe). |
| Throttle 5/minute sur `/login` et `/forgot-password` | ✅ | Tests dédiés → `429` + `Retry-After`. |
| `GET /me` et routes admin | ✅ | `MeController`, `AdminUserController`, tests associés. |
| Tokens/mots de passe jamais dans les logs | ✅ | Aucun log de token/mot de passe ajouté ; champs 2FA masqués ; tests sans dump de secret. |
| Pint passe | ✅ | `./vendor/bin/pint --test` → `PASS 103 files`. |
| Larastan passe sans erreur | ✅ | `./vendor/bin/phpstan analyse --memory-limit=512M` → `[OK] No errors`. |
| Suite complète non régressive | ✅ | `php artisan test` → `56 passed (249 assertions)`. |
| Base et seeders reproductibles | ✅ | `php artisan migrate:fresh --seed` → 34 utilisateurs, 20 événements, 148 inscriptions. |

---

## 4. Notes et écarts

| Point | Observation | Action / décision |
|---|---|---|
| CSRF 419 dans les tests | `PreventRequestForgery` ne s'active en mode test que si `APP_ENV=testing`. | Ajout de `APP_ENV => 'testing'` dans `tests/TestCase.php`. |
| 403 d'autorisation non JSON:API | Laravel transforme `AuthorizationException` en `AccessDeniedHttpException` avant les callbacks de rendu. | Les deux types sont désormais rendus avec le même 403 JSON:API. |
| Throttle natif de `/forgot-password` | Le broker Laravel limite déjà l'envoi à un token toutes les 60 s (422), ce qui masquait le limiteur 5/minute. | Le test désactive `auth.passwords.users.throttle` pour vérifier le middleware personnalisé, qui renvoie bien 429. |
| Cache Spatie pendant le seed | Le `PermissionRegistrar` met les permissions en cache avant leur création complète ; `syncPermissions()` échouait sur `events.create`. | `forgetCachedPermissions()` appelé après la création des permissions et avant l'attribution aux rôles. |
| URL de vérification protégée | `VerifyEmail::verificationUrl()` est `protected` et ne peut pas être appelée depuis un test. | Le test construit l'URL signée avec `URL::temporarySignedRoute('verification.verify', ...)`. |
| 2FA et confirmation de mot de passe | Fortify exige `password.confirm` avant d'activer/confirmer la 2FA (`confirmPassword => true`). | Les tests appellent `POST /api/v1/user/confirm-password` avant l'activation. |
| Passkeys | La fonctionnalité n'est pas activée dans `config/fortify.php`. | La migration et la configuration générées par Fortify sont conservées, sans route active. |
| Admin et policies | La ROADMAP interdit un contournement de policy par l'admin. | Aucun `Gate::before` ; l'admin reçoit les permissions explicitement via Spatie. |
