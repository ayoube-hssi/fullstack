# Phase 1 — Journal des commandes exécutées

**Date :** 2026-11-29  
**Répertoire de travail :** `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack`  
**Branche :** `hssi`  
**Shell :** PowerShell (Windows), commandes Artisan/Composer exécutées dans le conteneur `php`  
**Objectif de la Phase 1 (ROADMAP §8) :** API Laravel 13 vierge, versionnée, JSON, avec Sanctum installé.

> Ce fichier liste **toutes les commandes réellement exécutées** pendant la Phase 1, avec la description de ce que fait chaque commande et le résultat observé.

---

## 1. Commandes exécutées

| # | Commande exécutée | Description | Résultat / observation |
|---|---|---|---|
| 1 | `git status --short --branch; docker compose ps --format 'table {{.Name}}\t{{.Status}}'; Get-ChildItem -Force backend \| Select-Object Name,Mode` | Vérifie la branche, l'état des conteneurs et le contenu initial de `backend/`. | Branche `hssi...origin/hssi`, cinq conteneurs `Up`, `backend/` ne contient que `.gitkeep`. |
| 2 | `Remove-Item backend/.gitkeep; composer create-project laravel/laravel:^13.0 backend` | Supprime le fichier d'espace réservé puis tente de créer le projet Laravel depuis l'hôte. | **Échec** : l'hôte PHP n'a ni l'extension `zip` ni `unzip`/`7z`. Le dossier `backend/` est supprimé par Composer après l'échec. |
| 3 | `Get-ChildItem -Force backend \| Select-Object Name,Mode` | Confirme l'état du dossier après l'échec. | `backend/` n'existe plus. |
| 4 | `New-Item -ItemType Directory -Force backend \| Out-Null; docker compose exec -w /var/www php composer create-project laravel/laravel:^13.0 . --no-interaction` | Recrée le dossier puis lance `create-project` dans le conteneur PHP (qui possède l'extension `zip`). | **Succès** : Laravel `13.11.0`, framework `13.44.1`, 110 paquets installés, `.env` créé et clé générée. Avertissement MySQL : le volume existant utilisait encore `mysql_native_password`, incompatible avec MySQL 8.4. |
| 5 | `docker compose exec mysql mysql -uroot -prootsecret -e "ALTER USER 'events'@'%' IDENTIFIED WITH caching_sha2_password BY 'secret'; FLUSH PRIVILEGES; SELECT user,host,plugin FROM mysql.user WHERE user='events';"` | Tente de corriger le plugin d'authentification de l'utilisateur applicatif. | **Échec** : `ERROR 1524 (HY000): Plugin 'mysql_native_password' is not loaded`. Le compte root du volume hérité utilise encore cet ancien plugin. |
| 6 | `docker compose exec mysql mysql -uroot -prootsecret -e "SELECT user,host,plugin FROM mysql.user ORDER BY user,host;"` | Vérifie les plugins des comptes MySQL. | Même erreur `1524` : impossible d'interroger `mysql.user` avec le compte root concerné. |
| 7 | `docker compose down -v; docker compose up -d; docker compose ps` | Recrée les volumes MySQL/Redis (données de Phase 0 uniquement, sans valeur métier) et relance la pile avec MySQL 8.4 neuf. | Volumes supprimés puis recréés ; tous les services sont `Up`, MySQL `healthy`. |
| 8 | `docker compose exec mysql mysql -uroot -prootsecret -e "SELECT user,host,plugin FROM mysql.user WHERE user IN ('root','events') ORDER BY user,host;"; docker compose exec php php artisan migrate --force` | Confirme les plugins des comptes puis applique les migrations Laravel. | `root` et `events` utilisent `caching_sha2_password`. Migrations `users`, `cache`, `jobs` exécutées avec succès. |
| 9 | `docker compose exec php php artisan install:api --no-interaction` | Installe Sanctum, publie `routes/api.php`, ajoute la migration `personal_access_tokens` et l'exécute. | **Succès** : `laravel/sanctum v4.5.0` installé, API scaffolding installé. Rappel : ajouter `HasApiTokens` au modèle `User`. |
| 10 | Lecturer/écrire fichiers via l'éditeur (aucune commande shell) : `bootstrap/app.php`, `routes/api.php`, `config/app.php`, `.env`, `.env.example`, `AppServiceProvider.php`, `User.php` | Inspecte le squelette généré avant les modifications de configuration. | Fichiers Laravel 13 lus ; aucune commande shell supplémentaire. |
| 11 | `docker compose exec -w /var/www php php -v \| Select-Object -First 1; docker compose exec -w /var/www php composer -V; docker compose exec -w /var/www php composer require laravel/boost --dev --no-interaction` | Satisfait `backend/AGENTS.md` : vérifie PHP/Composer puis installe Laravel Boost. | PHP 8.5.13, Composer 2.11.3, `laravel/boost v2.10.4` installé avec `laravel/mcp`, `laravel/roster`, `symfony/yaml`, `composer/semver`. |
| 12 | `docker compose exec -w /var/www php php artisan boost:install --no-interaction` | Termine la configuration Boost (guidelines, skills, MCP). | 7 guidelines et 5 skills installés pour Claude Code ; `boost.json`, `CLAUDE.md`, `.claude/`, `.mcp.json` générés. |
| 13 | `docker compose exec -w /var/www php sh -c "mkdir -p routes/api && mv routes/api.php routes/api/v1.php && php artisan key:generate --force"` | Déplace les routes API vers `routes/api/v1.php` puis régénère la clé. | Le déplacement réussit, mais `key:generate` échoue : `bootstrap/app.php` pointe encore vers l'ancien `routes/api.php`. Corrigé à la commande/édition suivante. |
| 14 | Modifications via l'éditeur (aucune commande shell) | Met à jour `bootstrap/app.php` (`api: routes/api/v1.php`, `apiPrefix: 'api/v1'`, `statefulApi()`, `throttleApi('api')`, `redirectGuestsTo(null)`, désactivation des redirections pour les invités API, erreurs JSON:API en français) ; ajoute `config/cors.php` (`FRONTEND_URL`, credentials) ; passe `config/app.php` et `.env`/`.env.example` en `fr` / `fr_FR` avec `FRONTEND_URL` ; ajoute `HasApiTokens` à `User` ; écrit `AppServiceProvider` (limiteurs `api`, `login`, `registration`) et le contrôleur de base `jsonApiError()` ; ajoute `FRONTEND_URL` au service `php` dans `docker-compose.yml` et `SANCTUM_STATEFUL_DOMAINS` (avec `localhost:5173`) dans `.env`/`.env.example` et `.env.example` racine. | Configuration Phase 1 en place. |
| 15 | `docker compose exec -w /var/www php php artisan key:generate --force; docker compose exec -w /var/www php php artisan lang:publish --help` | Régénère la clé après la correction du fichier de routes et consulte les options de publication des traductions. | Clé régénérée avec succès ; `lang:publish` ne propose pas d'option `--locale`. |
| 16 | `docker compose exec -w /var/www php php artisan lang:publish --force` | Publie les fichiers de langue fournis par Laravel. | Fichiers `lang/en/*` publiés. Laravel 13 ne fournit pas `lang/fr` : les fichiers `lang/fr/{auth,passwords,pagination,validation}.php` sont ensuite écrits manuellement via l'éditeur, en français. |
| 17 | `docker compose exec -w /var/www php php artisan route:list --path=api; docker compose exec -w /var/www php php artisan test` | Vérifie le préfixe des routes puis lance la suite de tests. | `GET\|HEAD api/v1/user` listé avec le bon préfixe. Tests : **4 passed, 8 assertions**, dont `GET /up → 200` et la route protégée sans en-tête `Accept → 401 JSON`. |
| 18 | `curl -sS -i http://localhost:8000/api/v1/user` | Tente une requête HTTP réelle sans en-tête `Accept`. | **Échec** : `Empty reply from server`. Le serveur de développement n'était pas encore démarré (le service Docker `php` est FPM). |
| 19 | `docker compose exec php php artisan serve --host=0.0.0.0 --port=8000` (tâche d'arrière-plan) | Démarre le serveur de développement Laravel dans le conteneur. | Serveur actif sur `http://0.0.0.0:8000`. |
| 20 | `curl -sS -i http://localhost:8000/api/v1/user; curl -sS -i http://localhost:8000/up` | Retente les requêtes HTTP réelles juste après le démarrage du serveur. | Encore `Empty reply` : le serveur n'avait pas terminé son initialisation. |
| 21 | `curl -v http://127.0.0.1:8000/up; curl -v http://localhost:8000/up` | Vérifie le healthcheck en détail sur IPv4 et IPv6. | **200 OK** dans les deux cas, page HTML « Application up ». |
| 22 | `curl -sS -i http://127.0.0.1:8000/api/v1/user` | Vérifie la réponse JSON:API sans en-tête `Accept`. | **401 Unauthorized**, `Content-Type: application/vnd.api+json`, corps `{"errors":[{"status":"401","title":"Authentification requise.","detail":"Authentification requise."}]}`, en-têtes CORS `http://localhost:5173` + `Access-Control-Allow-Credentials: true`. |
| 23 | `docker compose exec -w /var/www php ./vendor/bin/pint --test` | Vérifie le formatage du code PHP. | **1 erreur** de style dans `bootstrap/app.php` (`lambda_not_used_import`, espaces opérateurs). |
| 24 | `docker compose exec -w /var/www php ./vendor/bin/pint` | Applique le formatage Pint. | 40 fichiers vérifiés, 1 problème corrigé. |
| 25 | `docker compose exec -w /var/www php php artisan test` | Relance les tests après formatage. | **4 passed, 8 assertions**. |
| 26 | `git status --short --branch; git check-ignore -v backend/.env backend/vendor/ backend/storage/logs/laravel.log` | Contrôle final de l'état Git et des règles d'ignorance appliquées au backend. | Branche `hssi`, `backend/.gitkeep` supprimé, nombreux fichiers Laravel non suivis. `backend/.env`, `backend/vendor/` et `backend/storage/logs/laravel.log` sont bien ignorés. |
| 27 | `curl -sS -o NUL -w '%{http_code}\n' http://127.0.0.1:8000/up` | Après la fin inattendue du shell d'arrière-plan (`Shell.NotFoundError`), vérifie que le serveur Laravel répond toujours. | **200** : le serveur est toujours joignable. |
| 28 | `docker compose exec php sh -c "ps aux \| grep '[a]rtisan serve' \|\| true"` | Tente de lister les processus `artisan serve` dans le conteneur. | `ps` n'est pas installé dans l'image PHP minimale ; diagnostic remplacé par la commande 29. |
| 29 | `docker compose top php` | Liste les processus réellement actifs dans le conteneur `php`. | `php artisan serve --host=0.0.0.0 --port=8000` (PID 57948) et son serveur PHP intégré (PID 59050) sont toujours actifs. Le message d'erreur concernait uniquement le wrapper de shell, pas le serveur. |
| 30 | `git status --short --branch` | Vérifie l'état de la branche avant l'indexation finale. | Branche `hssi`, fichiers racine modifiés et nombreux fichiers `backend/` non suivis. |
| 31 | `git diff --cached --name-only \| Where-Object { $_ -match '(^\|/)\.env$' }` | Contrôle qu'aucun fichier `.env` n'est indexé. | Aucune sortie : aucun `.env` n'est présent dans l'index. |
| 32 | `git add .; git status --short` | Indexe toutes les modifications Phase 1 puis affiche l'index. | 115 fichiers indexés (projet Laravel, Boost, traductions, tests et documentation). Avertissements Git sur la conversion LF → CRLF, sans impact. |
| 33 | `git commit -m "feat: initialize Phase 1 Laravel 13 API" -m "Scaffold Laravel 13 in backend with Sanctum, api/v1 routing, JSON:API errors in French, CORS, rate limiters, tests, and Phase 1 command journal."` | Crée le commit de la Phase 1 sur `hssi`. | Commit `da5fad3` : 115 fichiers modifiés, 15 821 insertions, 7 suppressions. |
| 34 | `git push origin hssi` | Publie le commit sur la branche distante `hssi`. | `51c2a5d..da5fad3  hssi -> hssi` : push réussi vers `https://github.com/ayoube-hssi/fullstack.git`. |
| 35 | `git status --short --branch; git log -2 --oneline` | Vérification finale : arbre de travail propre et ordre des commits. | Branche `hssi` synchronisée avec `origin/hssi`, aucun fichier en attente ; `da5fad3` au-dessus de `51c2a5d`. |

---

## 2. Fichiers créés ou modifiés

| Fichier | Rôle |
|---|---|
| `backend/` (projet Laravel) | Application Laravel `13.11.0` créée dans le conteneur `php`, avec `composer.json`, `composer.lock`, `artisan`, `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`. |
| `backend/routes/api/v1.php` | Routes API versionnées (ancien `routes/api.php`), montées avec le préfixe `api/v1`. |
| `backend/bootstrap/app.php` | Routage `api/v1`, `statefulApi()`, throttle API, désactivation des redirections pour les invités API, rendu JSON:API des erreurs en français. |
| `backend/config/cors.php` | CORS strict : origine `FRONTEND_URL`, `supports_credentials => true`, chemins `api/*` et `sanctum/csrf-cookie`. |
| `backend/config/app.php` | Locales par défaut `fr` / `fr_FR`. |
| `backend/lang/fr/*` | Messages de validation, auth, mots de passe et pagination en français. |
| `backend/app/Models/User.php` | Trait `HasApiTokens` de Sanctum ajouté. |
| `backend/app/Providers/AppServiceProvider.php` | Limiteurs `api` (60/min), `login` (5/min par e-mail + IP) et `registration` (10/heure par IP). |
| `backend/app/Http/Controllers/Api/V1/Controller.php` | Contrôleur de base avec méthode `jsonApiError()`. |
| `backend/tests/Feature/Api/V1/ApiBootstrapTest.php` | Tests Phase 1 : `/up` et 401 JSON sans `Accept`. |
| `backend/README.md` | Documentation d'installation et de démarrage de l'API. |
| `backend/.env`, `backend/.env.example` | Configuration locale (ignorée par Git pour `.env`) et modèle avec `FRONTEND_URL`, `APP_LOCALE=fr`, `DB_*` Docker et `SANCTUM_STATEFUL_DOMAINS=localhost,localhost:5173,...`. |
| `docker-compose.yml` | Ajout de `FRONTEND_URL` à l'environnement du service `php` pour CORS. |
| `CHANGELOG.md`, `README.md` | Mise à jour du suivi de version et de l'état du projet. |
| `docs/phase1-commands.md` | Ce journal des commandes. |

> Laravel Boost a aussi généré `backend/boost.json`, `backend/CLAUDE.md`, `backend/AGENTS.md`, `backend/.claude/` et `backend/.mcp.json` conformément à `backend/AGENTS.md`.

---

## 3. État final de la Definition of Done (Phase 1)

| Critère de la DoD (ROADMAP §8) | État | Preuve |
|---|---|---|
| `php artisan test` vert | ✅ | Commandes 17 et 25 : 4 tests réussis, 8 assertions. |
| `php artisan route:list` montre le préfixe `api/v1` | ✅ | Commande 17 : `GET\|HEAD api/v1/user`. |
| Une requête sans `Accept` reçoit du JSON | ✅ | Commandes 17 et 22 : `Content-Type: application/vnd.api+json` et erreur 401 JSON:API en français. |
| Sanctum installé | ✅ | Commande 9 : `laravel/sanctum v4.5.0`, migration `personal_access_tokens`, trait `HasApiTokens` ajouté. |
| Erreurs API JSON même sans `Accept` | ✅ | `shouldRenderJsonWhen()` dans `bootstrap/app.php` ; vérifié en HTTP (commande 22). |
| `.env` non suivi par Git | ✅ | Commande 26 : `backend/.env` ignoré par `backend/.gitignore:3`. |

---

## 4. Notes et écarts

| Point | Observation | Action / décision |
|---|---|---|
| `composer create-project` depuis l'hôte | PHP XAMPP sans extension `zip` | Exécution depuis le conteneur `php`, qui possède `zip` et `unzip`. |
| Volume MySQL hérité de la Phase 0 | Comptes `root`/`events` avec `mysql_native_password`, plugin absent en MySQL 8.4 | Volumes recréés (`docker compose down -v`) car aucune donnée métier n'existait encore. |
| `lang:publish` ne publie pas le français | Laravel 13 ne fournit que `lang/en` | Fichiers `lang/fr/*` écrits manuellement avec les messages français. |
| Serveur HTTP | Le service Docker `php` est FPM et n'écoute pas directement sur 8000 | `php artisan serve` lancé dans le conteneur pour la vérification HTTP ; à relancer selon le besoin. |
| Boost / agent tooling | Fichiers `.claude/`, `.mcp.json`, `boost.json`, `CLAUDE.md`, `AGENTS.md` générés dans `backend/` | Conservés tels quels ; à décider s'ils doivent être versionnés ou ignorés. |
