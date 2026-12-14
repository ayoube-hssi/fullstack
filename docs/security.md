# Sécurité — Phase 12

Date : 2026-12-14  
Périmètre : backend Laravel 13, API `api/v1`, frontend React/Vite, Docker local, procédures de production.

## Résultats globaux

| Contrôle | Résultat | Preuve |
|---|---|---|
| `composer audit` | Aucune alerte | `No security vulnerability advisories found.` |
| `npm audit --audit-level=low` | 0 vulnérabilité | `found 0 vulnerabilities` |
| Dépendances mineures | À jour | `composer outdated --direct --minor-only` → `All your direct dependencies are up to date` ; `npm update` → 0 vulnérabilité |
| En-têtes HTTP | Conformes | `curl -I http://localhost:8000/api/v1/events` (voir §4.4) |
| Test de charge | 1 seule confirmation sur 20 requêtes concurrentes | `backend/scripts/load_registration.php` |
| Restauration MySQL | Cohérente | dump → `events_restore_test` → `migrate --force` → counts identiques |
| Lighthouse accessibility | 100 sur 6 pages testées | accueil, catalogue, connexion, détail, tableau de bord, mes événements |
| Tests automatisés | voir `docs/phase12-commands.md` | backend + frontend + headers + régression logs/erreurs |

> Aucun environnement de production ni credentials n'ont été fournis. Les étapes de production sont donc **documentées** (§5), pas exécutées localement.

---

## 1. Authentification / autorisation

- [x] **Fortify + Sanctum uniquement ; aucune session artisanale.** `config/fortify.php`, `app/Providers/FortifyServiceProvider.php`, `bootstrap/app.php` (`statefulApi()`). Le frontend consomme des cookies de session Sanctum protégés par CSRF (`frontend/src/lib/api/http.js`) ; aucun contrôleur de session maison.
- [x] **`auth:sanctum` sur toutes les routes non publiques ; `verified` pour les organisateurs.** `routes/api/v1.php` : seules `GET /events`, `GET /events/{event:slug}` et `GET /categories` sont publiques ; les routes d'écriture événement/inscription sont `auth:sanctum` + `verified` ; l'admin est `auth:sanctum` + `role:admin` + `two-factor`.
- [x] **Policies partout, refus par défaut.** `app/Providers/AuthServiceProvider.php` enregistre `EventPolicy`, `RegistrationPolicy`, `UserPolicy` ; les contrôleurs passent par `authorize()` / `can()`. Aucun `Gate::before` d'élévation n'est défini : un admin n'obtient aucun droit implicite, uniquement les permissions Spatie explicites (`RoleAndPermissionSeeder`).
- [x] **Rôles et permissions fines.** `admin`, `organisateur`, `participant` et les 7 permissions (`events.create/update/publish/delete`, `registrations.read/manage`, `users.manage`) sont définies dans `database/seeders/RoleAndPermissionSeeder.php`.
- [x] **2FA obligatoire pour `admin`, recommandée pour `organisateur`.** Fortify active la 2FA et la confirmation ; `app/Http/Middleware/EnsureTwoFactorIsConfirmed.php` bloque `/api/v1/admin/*` sans `two_factor_confirmed_at`. Aucune surface admin hors de ce préfixe.
- [x] **Throttling.** Limiteur `login` 5/min clé `email + IP` (`FortifyServiceProvider`) ; `ThrottlePasswordReset` 5/min sur `password.email` ; limiteur global `api` 60/min appliqué dans `bootstrap/app.php`.
- [x] **Vérification e-mail avant publication.** `App\Models\User implements MustVerifyEmail` ; middleware `verified` sur les routes d'écriture ; `EnsureEmailIsVerified` renvoie une erreur JSON:API 403.
- [x] **Tokens Sanctum : abilities, expiration, révocation, aucun token dans `localStorage`.** Le SPA n'émet pas de PAT : cookies httpOnly + CSRF uniquement ; `config/sanctum.php` fixe `expiration` à `SANCTUM_TOKEN_EXPIRATION=1440` (défaut), les tokens peuvent être révoqués individuellement via `PersonalAccessToken`, et `backend/scripts/load_registration.php` montre l'émission avec ability `registrations.create`. Recherche frontend : aucun `localStorage` de token (seul `sessionStorage` sert à un message flash).

## 2. Validation et données

- [x] **Entrées validées.** Les corps de requêtes passent par `app/Http/Requests/Api/V1/*` (`StoreEventRequest`, `UpdateEventRequest`, `PublishEventRequest`, `RegisterRequest`, `CancelRegistrationRequest`, `UpdateUserRoleRequest`) ; l'authentification est validée par les actions Fortify. Les paramètres de listing sont bornés dans `app/Data/EventFilterData.php` et les contrôleurs (`per_page` ramené à `[1, 50]`, statuts/rôles filtrés sur des listes fermées).
- [x] **`$fillable` explicite, pas de mass-assignment brut.** `User`, `Event`, `Registration`, `Category` déclarent `#[Fillable(...)]`. Aucun `create($request->all())` / `fill($request->all())` ; les rares `forceFill()` sont internes et portent sur des compteurs/flags de confiance.
- [x] **Aucune requête SQL brute non liée.** `EloquentEventRepository` utilise désormais `whereKey(null)` pour le filtre « brouillon public » impossible ; aucun `DB::raw`, `selectRaw`, `orderByRaw` ou `statement` dangereux.
- [x] **Échappement React, pas de HTML injecté.** Aucun `dangerouslySetInnerHTML` dans `frontend/src` ; CSP stricte côté API.
- [x] **Upload sécurisé.** `mimes:jpeg,png,webp|max:2048`, disque privé `storage/app/private`, nom `Str::uuid().'.'.$extension`, URL signée temporaire (30 min) dans `EventResource`.
- [x] **Pagination et profondeur des `include`.** `per_page` plafonné à 50 partout ; les relations incluses sont explicitement allowlistées (`organizer,category`, `event`, `user`) et résolues uniquement si préchargées : profondeur maximale 1, donc plus stricte que la limite 2 demandée. Aucun package `laravel-json-api` n'introduit de `JsonApiResource::maxRelationshipDepth` à configurer.

## 3. Transport et environnement

- [x] **HTTPS/HSTS/cookies en production.** `backend/.env.production.example` impose `APP_URL`/`FRONTEND_URL` en HTTPS, `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`, `APP_ENV=production` ; `config/session.php` utilise `httpOnly=true`, `sameSite=lax`. HSTS est émis par `AddSecurityHeaders` (`SECURITY_HSTS_*`) et honoré par les navigateurs uniquement sur HTTPS.
- [x] **CORS explicite.** `config/cors.php` : `allowed_origins => [env('FRONTEND_URL', 'http://localhost:5173')]`, `supports_credentials => true`, aucun `*`.
- [x] **CSRF Laravel 13.** `bootstrap/app.php` appelle `statefulApi()` ; `config/sanctum.php` utilise `ValidateCsrfToken`, qui étend `PreventRequestForgery` dans Laravel 13 ; le frontend récupère `/sanctum/csrf-cookie` et envoie `X-XSRF-TOKEN` + `X-Requested-With`. Les en-têtes `Origin`/`Referer` sont donc validés par le middleware du framework.
- [x] **Secrets hors dépôt.** `.env`, `.env.production`, `.env.backup` ignorés ; `.env.example` et `.env.production.example` ne contiennent que des valeurs factices ou des placeholders explicites ; production = coffre/variables d'environnement.
- [x] **Erreurs génériques en production.** `APP_DEBUG=false` dans le modèle de production ; `bootstrap/app.php` renvoie un JSON:API 500 générique pour tout `Throwable` non géré, préserve les statuts HTTP délibérés via `HttpExceptionInterface` (403/404/409…, en-têtes d'exception conservés) et le `429`/`Retry-After` du throttling, sans jamais exposer de message d'exception ni de stack trace (`tests/Feature/Api/V1/ApiErrorHandlingTest.php`).
- [x] **Droits MySQL minimum.** Procédure SQL au §5 : l'utilisateur applicatif n'a que `SELECT/INSERT/UPDATE/DELETE` ; un compte distinct est utilisé pour les migrations DDL.
- [x] **En-têtes de sécurité.** `app/Http/Middleware/AddSecurityHeaders.php` appliqué globalement : `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, CSP, HSTS, suppression de `X-Powered-By`. Test de régression : `tests/Feature/SecurityHeadersTest.php`.
- [x] **Audits en CI et dépendances dev absentes en prod.** `.github/workflows/ci.yml` exécute `composer audit`, `php artisan test`, `npm audit --audit-level=high`, `npm run lint`, `npm run build`, et un job distinct vérifie `composer install --no-dev` (absence de `vendor/laravel/boost`).
- [x] **Journaux sans données sensibles.** `app/Logging/RedactSensitiveProcessor.php` est branché sur les canaux `single`, `daily`, `monthly` : mots de passe, tokens, secrets, e-mails et numéros de téléphone sont masqués, y compris dans les messages et contextes imbriqués. Test : `tests/Unit/RedactSensitiveProcessorTest.php`. Aucun Telescope/Pulse installé ni activé.

## 4. Métier et accessibilité

- [x] **Capacité et date limite côté serveur.** `app/Actions/RegisterParticipant.php` verrouille l'événement, vérifie `status`, `registration_deadline` et le nombre de confirmations dans une transaction.
- [x] **Inscription atomique et unique.** `lockForUpdate()` + index `UNIQUE(event_id, user_id)` dans `database/migrations/2026_11_30_185235_create_registrations_table.php`. Test de charge : 20 requêtes concurrentes → 1 confirmation, 19 conflits `409`, `reserved_count = 1`.
- [x] **Annulation sans suppression physique.** `app/Actions/CancelRegistration.php` passe le statut à `cancelled`, horodate, motive et recalcule `reserved_count` ; les événements utilisent `SoftDeletes`.
- [x] **CSV protégé.** `RegistrationController::csvSafe()` préfixe par `'` toute valeur commençant par `=`, `+`, `-` ou `@`.
- [x] **Accessibilité.** Navigation clavier vérifiée (premier tab stop = lien « Gestion des événements »), `lang="fr"`, un `h1` par page, `aria-label` sur les barres de progression, icônes décoratives sans label superflu. Lighthouse accessibility = 100 sur `/`, `/evenements`, `/connexion`, `/evenements/evenement-accessibilite-clavier`, `/tableau-de-bord`, `/mes-evenements`.

---

## 4.4 Relevé des en-têtes (local)

```http
HTTP/1.1 200 OK
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: camera=(), microphone=(), geolocation=()
Content-Security-Policy: default-src 'self'; base-uri 'self'; frame-ancestors 'none';
    object-src 'none'; img-src 'self' data: blob: https:; style-src 'self' 'unsafe-inline';
    script-src 'self'; connect-src 'self' 'http://localhost:5173' 'http://localhost:8000';
    form-action 'self'
Strict-Transport-Security: max-age=31536000; includeSubDomains
```

`connect-src` est généré depuis `config/security.php` (`FRONTEND_URL`, `APP_URL`) : il suit automatiquement les URL HTTPS de production. `X-Powered-By` est absent (`expose_php=Off` dans `docker/php/Dockerfile` + `header_remove()`).

---

## 5. Procédure de production (documentée, non exécutée ici)

### 5.1 Configuration minimale

1. Copier `backend/.env.production.example` vers le stockage sécurisé de l'environnement (jamais dans le dépôt).
2. Générer `APP_KEY` avec `php artisan key:generate --show`.
3. Renseigner `APP_URL` et `FRONTEND_URL` en **HTTPS**, `SESSION_SECURE_COOKIE=true`, `SANCTUM_STATEFUL_DOMAINS` avec les domaines réels (sans joker).
4. `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=info`, `MAIL_MAILER=resend` avec clé issue du coffre.
5. Derrière un proxy TLS, configurer les proxies de confiance et laisser Laravel générer les URL HTTPS ; ne pas désactiver HSTS.

### 5.2 Utilisateur MySQL least-privilege

```sql
-- Compte applicatif (runtime) : pas de DDL, pas de DROP.
CREATE USER 'evenements_app'@'%' IDENTIFIED BY '<secret-du-coffre>';
GRANT SELECT, INSERT, UPDATE, DELETE ON evenements.* TO 'evenements_app'@'%';

-- Compte distinct pour les migrations uniquement.
CREATE USER 'evenements_migrate'@'%' IDENTIFIED BY '<autre-secret-du-coffre>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
  ON evenements.* TO 'evenements_migrate'@'%';
FLUSH PRIVILEGES;
```

Le déploiement utilise `evenements_migrate` pour `php artisan migrate --force`, puis redémarre l'application avec `evenements_app`.

### 5.3 Suppression des comptes de test et des données de démo

À exécuter **après** une sauvegarde vérifiée, sur la base de production clonée en recette d'abord :

```bash
# 1. Sauvegarde
docker compose exec -T mysql sh -lc \
  "mysqldump -uroot -prootsecret events > /tmp/avant-nettoyage.sql"

# 2. Inventaire des comptes à retirer (motifs connus)
docker compose exec -T mysql mysql -uroot -prootsecret -D events -e \
  "SELECT id, email FROM users WHERE email LIKE '%@example.test' OR email LIKE '%@evenements.test';"

# 3. Suppression ciblée (remplacer les identifiants par ceux de l'étape 2)
docker compose exec -T mysql mysql -uroot -prootsecret -D events -e \
  "DELETE FROM personal_access_tokens WHERE tokenable_type='App\\Models\\User' AND tokenable_id IN (...);
   DELETE FROM registrations WHERE user_id IN (...);
   DELETE FROM events WHERE organizer_id IN (...);
   DELETE FROM users WHERE id IN (...);"

# 4. Contrôle d'absence
docker compose exec -T mysql mysql -uroot -prootsecret -D events -e \
  "SELECT COUNT(*) AS restants FROM users WHERE email LIKE '%@example.test' OR email LIKE '%@evenements.test';"
```

Comptes concernés dans l'environnement local : `smoke.phase11.org@example.test`, `smoke.phase11.part@example.test`, `smoke.reset.p9@example.test`, `smoke.unverified.p9@example.test`, les comptes `load.*@example.test`, ainsi que les comptes de seeder `*@evenements.test`. Les mots de passe de démonstration doivent être changés ou ces comptes supprimés avant mise en production. Le script de charge `backend/scripts/load_registration.php` nettoie automatiquement ses propres données.

### 5.4 Déploiement sans interruption (référence Phase 13)

```bash
php artisan down --render="errors::503"
git pull
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
npm ci && npm run build
php artisan up
```

Après déploiement : vérifier `curl -I https://api.exemple.test/up`, relire les en-têtes, contrôler `/up` et les files `failed_jobs`.
