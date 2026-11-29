# Phase 0 — Journal des commandes exécutées

**Date :** 2026-11-29  
**Répertoire de travail :** `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack`  
**Shell :** PowerShell (Windows)  
**Objectif de la Phase 0 (ROADMAP §8) :** disposer d'un environnement reproductible.

> Ce fichier liste **toutes les commandes réellement exécutées** pendant la Phase 0, avec la description de ce que fait chaque commande et le résultat observé. Les commandes suggérées pour terminer la DoD sont regroupées en fin de document et clairement séparées.

---

## 1. Commandes exécutées

| # | Commande exécutée | Description | Résultat / observation |
|---|---|---|---|
| 1 | `Get-ChildItem -Force \| Select-Object Mode,Name` | Liste tous les éléments du dossier, y compris les éléments cachés. | Contenu initial : `.git/` et `ROADMAP.md` uniquement. |
| 2 | `git status --short --branch` | Affiche la branche courante, le suivi distant et les fichiers modifiés. | Branche `main` qui suit `origin/main`, arbre de travail propre. |
| 3 | `$tools = 'php','composer','node','npm','mysql','docker','git'; foreach ($t in $tools) { $c = Get-Command $t -ErrorAction SilentlyContinue; if ($c) { Write-Output "$t => $($c.Source)" } else { Write-Output "$t => NOT FOUND" } }` | Vérifie la présence et l'emplacement de chaque outil requis par la Phase 0. | Tous les outils sont présents : PHP (XAMPP), Composer, Node/npm, client MySQL (en réalité MariaDB), Docker, Git. |
| 4 | `php -v` | Affiche la version de PHP installée sur l'hôte. | **PHP 8.5.13** (XAMPP). Conforme à « ≥ 8.3 » ; la Phase 0 visait initialement l'image Docker 8.4 recommandée par la ROADMAP, puis 8.5.13 sur demande. |
| 5 | `composer -V` | Affiche la version de Composer. | **Composer 2.11.3**. Conforme. |
| 6 | `node -v` | Affiche la version de Node.js. | **v22.18.0** avant mise à niveau (voir commande 38). |
| 7 | `npm -v` | Affiche la version de npm. | **11.21.3**. |
| 8 | `mysql --version` | Affiche la version du client MySQL de l'hôte. | **MariaDB 13.0.2** (client 15.2), et non un client MySQL 8. À noter : le serveur MySQL 8 est fourni par Docker ; voir §4. |
| 9 | `git --version` | Affiche la version de Git. | **2.50.1.windows.1**. Conforme. |
| 10 | `docker --version` | Affiche la version du moteur Docker. | **Docker 29.9.3**. |
| 11 | `docker compose version` | Affiche la version de Docker Compose (v2). | **v5.7.0**. Conforme. |
| 12 | `php -m \| Select-String -Pattern '^(pdo_mysql\|mbstring\|openssl\|tokenizer\|xml\|ctype\|json\|fileinfo\|gd)$' \| ForEach-Object { $_.Line }` | Vérifie les extensions PHP obligatoires listées dans la ROADMAP. | Présentes : `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`. **Absente : `gd`** sur l'hôte (elle sera installée dans l'image Docker). |
| 13 | `php -m \| Select-String -Pattern 'gd\|intl\|zip\|bcmath\|curl\|dom\|simplexml' \| ForEach-Object { $_.Line }` | Complément de vérification des extensions utiles à Laravel. | Présentes : `bcmath`, `curl`, `dom`, `random`, `SimpleXML`. Absentes : `gd`, `intl`, `zip` sur l'hôte (installées dans l'image Docker). |
| 14 | `docker info --format '{{.ServerVersion}}'` | Teste si le démon Docker est accessible. | **Échec** : « failed to connect to the docker API … dockerDesktopLinuxEngine ». Le démon n'était pas démarré. |
| 15 | Création de fichiers via l'éditeur (aucune commande shell) : `docker-compose.yml`, `docker/php/Dockerfile`, `.env.example`, `.gitignore`, `backend/.gitkeep`, `frontend/.gitkeep`, `docs/adr/.gitkeep` | Met en place la structure et la configuration reproductible : services `php`/`mysql`/`redis`/`mailpit`, image PHP 8.4 avec extensions, variables d'environnement factices et règles Git. | 7 fichiers créés. Aucun `.env` réel n'a été créé (seulement `.env.example`). |
| 16 | `git check-ignore -v .env backend/vendor/ frontend/node_modules/ backend/storage/logs/laravel.log backend/.phpunit.cache frontend/playwright-report/index.html` | Vérifie que les secrets et dépendances sont bien ignorés par Git et affiche la règle correspondante. | `.env`, `vendor/`, `node_modules/`, `.phpunit.cache` et `playwright-report/` ignorés. **Exception :** `backend/storage/logs/laravel.log` n'était pas ignoré (motif trop spécifique à la racine). |
| 17 | Modification de `.gitignore` via l'éditeur (aucune commande shell) : remplacement de `storage/.../*` par `**/storage/.../*` | Corrige le motif pour qu'il s'applique à n'importe quel niveau (notamment `backend/storage/logs`). | Règles `**/storage/logs/*`, `**/storage/framework/cache/data/*`, `**/storage/framework/sessions/*` et `**/storage/framework/views/*` ajoutées. |
| 18 | `git check-ignore -v .env backend/vendor/ frontend/node_modules/ backend/storage/logs/laravel.log backend/storage/framework/cache/data/abc backend/.phpunit.cache frontend/playwright-report/index.html` | Revérifie l'ensemble des motifs après correction. | **Tous les chemins sont ignorés**, y compris `backend/storage/logs/laravel.log` (règle `.gitignore:11:**/storage/logs/*`) et le cache framework. |
| 19 | `docker compose config --quiet; if ($LASTEXITCODE -eq 0) { Write-Output 'docker compose config: VALID' } else { Write-Output "docker compose config: FAILED ($LASTEXITCODE)" }` | Valide la syntaxe de `docker-compose.yml` **sans** démarrer les conteneurs (le démon n'est pas nécessaire). | `docker compose config: VALID`. |
| 20 | `git status --short --branch` | Contrôle final de l'état du dépôt après création des fichiers. | `main...origin/main` avec les nouveaux fichiers non suivis : `.env.example`, `.gitignore`, `backend/`, `docker-compose.yml`, `docker/`, `docs/`, `frontend/`. **Aucun `.env` suivi.** |
| 21 | Script PowerShell de démarrage Docker : test de `docker info`, `Start-Process -FilePath 'C:\Program Files\Docker\Docker\Docker Desktop.exe'`, attente du démon, puis `docker compose up -d` et `docker compose ps` | Démarre Docker Desktop si le démon est arrêté, puis lance les quatre services en arrière-plan et affiche leur état. | **Succès.** Docker Desktop a démarré, l'image `fullstack-events-php` a été construite (PHP 8.4 + extensions), les volumes et le réseau ont été créés, et les quatre conteneurs sont `Up` (`events-mysql` et `events-mailpit` en `healthy`). Vérifié ensuite par la commande 22. |
| 22 | `docker compose ps` | Affiche l'état des quatre conteneurs après le démarrage. | `events-mailpit` Up (healthy), `events-mysql` Up (healthy), `events-php` Up, `events-redis` Up. Ports : 8000, 3306, 6379, 1025, 8025. |
| 23 | `docker compose exec php php -v` | Vérifie la version de PHP à l'intérieur du conteneur `php`. | **PHP 8.4.28** (NTS) avant la mise à niveau (voir commande 48). |
| 24 | `docker compose exec php composer -V` | Vérifie la version de Composer à l'intérieur du conteneur `php`. | **Composer 2.11.3**, exécutant PHP 8.4.28. |
| 25 | `docker compose exec mysql mysql --version` | Vérifie la version du serveur MySQL depuis le conteneur (contourne le client MariaDB de l'hôte). | **MySQL 8.0.46** avant la mise à niveau (voir commande 48). |
| 26 | `docker compose exec php php -m \| Select-String -Pattern '^(pdo_mysql\|mbstring\|openssl\|tokenizer\|xml\|ctype\|json\|fileinfo\|gd\|zip\|intl\|bcmath\|pcntl\|exif\|dom\|simplexml\|xmlwriter)$' \| ForEach-Object { $_.Line }` | Confirme que toutes les extensions PHP requises sont chargées dans le conteneur. | Présentes : `bcmath`, `ctype`, `dom`, `exif`, `fileinfo`, `gd`, `intl`, `json`, `mbstring`, `openssl`, `pcntl`, `pdo_mysql`, `SimpleXML`, `tokenizer`, `xml`, `xmlwriter`, `zip`. |
| 27 | `winget show --id OpenJS.NodeJS.LTS --exact --versions 2>$null \| Select-Object -First 20` | Liste les versions LTS disponibles pour Node.js dans winget. | **26.13.1** et 26.13.0 présentes ; la version cible est bien disponible. |
| 28 | `docker manifest inspect php:8.5.13-fpm` | Vérifie que l'image Docker PHP 8.5.13 existe sur le registre. | Image trouvée (`EXISTS`). |
| 29 | `docker manifest inspect node:26.13.1` | Vérifie que l'image Docker Node 26.13.1 existe sur le registre. | Image trouvée (`EXISTS`). |
| 30 | `docker manifest inspect mysql:8.4` | Vérifie que l'image Docker MySQL 8.4 existe sur le registre. | Image trouvée (`EXISTS`). |
| 31 | Recherche web (outil, pas une commande shell) : `PHP 8.5 dom extension lexbor/html/parser.h liblexbor-dev docker` | Cherche comment compiler `dom` avec PHP 8.5 après l'échec de la commande 42. | PHP 8.5 intègre désormais `lexbor` et compile `dom` dans le binaire officiel : inutile de l'installer séparément. |
| 32 | `$identity = [Security.Principal.WindowsIdentity]::GetCurrent(); $principal = New-Object Security.Principal.WindowsPrincipal($identity); Write-Output "Admin: $($principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator))"; winget list --id OpenJS.NodeJS.LTS --exact` | Vérifie les droits administrateur et cherche un paquet winget LTS déjà installé. | `Admin: False` ; aucun paquet `OpenJS.NodeJS.LTS` installé (l'installation existante utilise l'ID `OpenJS.NodeJS.22`). |
| 33 | `node -v; npm -v; where.exe node` | Relevé des versions et du chemin de Node avant mise à niveau. | `v22.18.0`, npm `11.21.3`, binaire `C:\Program Files\nodejs\node.exe`. |
| 34 | `winget list --name "Node.js" 2>$null \| Select-Object -First 20; winget show --id OpenJS.NodeJS --exact --versions 2>$null \| Select-Object -First 10` | Identifie l'ID winget réellement installé et liste les versions du canal Node non-LTS. | Installé : `OpenJS.NodeJS.22` version `22.18.0`. Canal courant : 26.12.1 et inférieures (26.13.1 est sur le canal LTS). |
| 35 | `winget show --id OpenJS.NodeJS.LTS --exact --version 26.13.1 2>$null \| Select-Object -First 40` | Affiche les métadonnées du paquet LTS 26.13.1. | Paquet trouvé ; version de sécurité, notes de version (CVE HTTP/2 et TLS), licence MIT. |
| 36 | `winget show --id OpenJS.NodeJS.LTS --exact --version 26.13.1 2>$null \| Select-String -Pattern 'Scope\|Installer\|Architecture\|Download\|Sha256'` | Extrayait l'information d'installation (type, URL, empreinte). | Installer WiX : `https://nodejs.org/dist/v26.13.1/node-v26.13.1-x64.msi`, SHA256 `0398ced8…b45`. |
| 37 | `winget install --id OpenJS.NodeJS.LTS --exact --version 26.13.1 --silent --accept-source-agreements --accept-package-agreements --disable-interactivity` | Installe Node.js LTS 26.13.1 sur la machine (remplace la version 22). | Téléchargement vérifié (hash conforme), élévation demandée puis **installation réussie**. |
| 38 | `node -v; npm -v; where.exe node; winget list --name "Node.js" 2>$null \| Select-Object -First 10` | Vérifie la mise à niveau locale de Node. | **Node v26.13.1**, npm 11.21.3, winget `OpenJS.NodeJS.LTS` 26.13.1. |
| 39 | Modifications via l'éditeur (aucune commande shell) : `docker/php/Dockerfile` (`ARG PHP_VERSION=8.4` → `8.5.13`), `docker-compose.yml` (ajout du service `node:26.13.1`, `mysql:8.0` → `mysql:8.4`, retrait de `--default-authentication-plugin=mysql_native_password` incompatible MySQL 8.4), `.env.example` (`PHP_VERSION`, `NODE_VERSION`, `VITE_PORT`) | Applique les versions demandées dans Docker et prépare le service frontend. | Configuration mise à jour ; le paramètre `--default-authentication-plugin` a été supprimé car MySQL 8.4 ne le prend plus en charge. |
| 40 | `docker compose config --quiet; if ($LASTEXITCODE -ne 0) { Write-Output 'Invalid compose file'; exit 1 }; Write-Output 'Compose config valid'; docker compose down; docker compose up -d --build; if ($LASTEXITCODE -eq 0) { docker compose ps } else { Write-Output "up failed: $LASTEXITCODE" }` | Valide la configuration, arrête l'ancienne pile puis reconstruit et relance tous les services avec les nouvelles images. | Config valide ; images PHP/MySQL/Node téléchargées ; conteneurs `Up`. **Problème :** PHP est resté en 8.4 car la valeur par défaut du build arg dans Compose (`${PHP_VERSION:-8.4}`) écrasait le `ARG` du Dockerfile. |
| 41 | Modification via l'éditeur (aucune commande shell) : `PHP_VERSION: ${PHP_VERSION:-8.4}` → `PHP_VERSION: ${PHP_VERSION:-8.5.13}` dans `docker-compose.yml` | Corrige la valeur par défaut du build argument pour qu'il utilise PHP 8.5.13. | Build arg aligné sur le Dockerfile et sur `.env.example`. |
| 42 | `docker compose up -d --build --no-deps php; if ($LASTEXITCODE -eq 0) { docker compose ps php } else { Write-Output "php rebuild failed: $LASTEXITCODE" }` | Reconstruit uniquement le service `php` sans redémarrer ses dépendances. | **Échec** : l'extension `dom` ne compile plus avec l'en-tête `lexbor/html/parser.h` manquant sous PHP 8.5. |
| 43 | `docker run --rm php:8.5.13-fpm sh -c "apt-get update -qq >/dev/null 2>&1; apt-cache search lexbor; echo '--- src ---'; ls /usr/src/php/ext/dom \| Select-String lexbor"` | Tente de trouver un paquet Debian `lexbor` et les sources de l'extension `dom` dans l'image officielle. | Aucun paquet `lexbor` trouvé ; `Select-String` n'existe pas dans `sh` et les sources d'extensions ne sont pas incluses dans l'image `fpm`. Diagnostic incomplet mais inutile après la commande 44. |
| 44 | `docker run --rm php:8.5.13-fpm php -m` | Liste les extensions déjà compilées dans l'image PHP 8.5.13 officielle. | `dom`, `lexbor`, `mbstring`, `SimpleXML`, `xml`, `xmlwriter`, `uri`, `OPcache` sont déjà présents : ces extensions ne doivent plus être installées via `docker-php-ext-install`. |
| 45 | Modification via l'éditeur (aucune commande shell) : simplification de `docker/php/Dockerfile` | Supprime `libxml2-dev`, `libonig-dev` et les extensions désormais natives de PHP 8.5 (`dom`, `mbstring`, `xml`, `xmlwriter`, `simplexml`, `ctype`, `json`, `fileinfo`, `openssl`, `tokenizer`) ; ne conserve que `pdo_mysql`, `gd`, `zip`, `intl`, `bcmath`, `pcntl`, `exif`. | Dockerfile compatible PHP 8.5 (plus d'erreur `lexbor`). |
| 46 | `docker compose up -d --build --no-deps php; if ($LASTEXITCODE -eq 0) { docker compose ps php } else { Write-Output "php rebuild failed: $LASTEXITCODE" }` | Relance la reconstruction du service `php` après correction du Dockerfile. | **Succès** : image `fullstack-events-php` reconstruite avec PHP 8.5.13, conteneur `events-php` `Up`. |
| 47 | `docker compose ps` | Contrôle de l'état final des services après la mise à niveau. | Cinq services `Up` : `events-mailpit` (healthy), `events-mysql` (healthy, image `mysql:8.4`), `events-node` (image `node:26.13.1`), `events-php` (PHP 8.5.13), `events-redis`. |
| 48 | `Write-Output '--- host ---'; node -v; npm -v; php -v \| Select-Object -First 1; composer -V; mysql --version; Write-Output '--- php container ---'; docker compose exec php php -v \| Select-Object -First 1; docker compose exec php composer -V; Write-Output '--- mysql container ---'; docker compose exec mysql mysql --version; Write-Output '--- node container ---'; docker compose exec node node -v; docker compose exec node npm -v` | Vérification finale des versions demandées, sur l'hôte et dans les conteneurs. | Hôte : Node **v26.13.1**, PHP 8.5.13, Composer 2.11.3, client MariaDB 13.0.2. Conteneurs : PHP **8.5.13**, Composer 2.11.3, MySQL **8.4.13** (image `mysql:8.4`), Node **v26.13.1**, npm 11.20.0. |
| 49 | `docker compose exec php php -m` | Contrôle final des extensions PHP dans le conteneur reconstruit. | `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd`, `zip`, `intl`, `bcmath`, `pcntl`, `exif`, `dom`, `SimpleXML`, `xmlwriter` et `lexbor` sont chargés. |
| 50 | Modifications via l'éditeur (aucune commande shell) : `docker-compose.yml` (`image: node:${NODE_VERSION:-26.13.1}`, `image: mysql:${MYSQL_VERSION:-8.4}`) et `.env.example` (ajout de `MYSQL_VERSION=8.4`) | Rend les versions Node/MySQL configurables depuis `.env`, comme `PHP_VERSION`. | Valeurs par défaut inchangées : aucune recréation de conteneur nécessaire. |
| 51 | `docker compose config --quiet; if ($LASTEXITCODE -eq 0) { Write-Output 'docker compose config: VALID' } else { Write-Output "docker compose config: FAILED ($LASTEXITCODE)" }; git check-ignore -v .env; git status --short --branch` | Revalide la configuration après paramétrage des images, confirme que `.env` reste ignoré et affiche l'état Git. | `docker compose config: VALID` ; `.gitignore:2:.env` ; branche `main...origin/main` avec uniquement des fichiers **non suivis** (aucun `.env` suivi). |

---

## 2. Fichiers créés ou modifiés

| Fichier | Rôle |
|---|---|
| `docker-compose.yml` | Définit les services `php` (build PHP `${PHP_VERSION:-8.5.13}`), `node` (`node:${NODE_VERSION:-26.13.1}`, montage de `./frontend`, port 5173), `mysql` (`mysql:${MYSQL_VERSION:-8.4}`, `utf8mb4_unicode_ci`, healthcheck), `redis` (7 alpine) et `mailpit` (SMTP 1025 / UI 8025), plus les volumes persistants. |
| `docker/php/Dockerfile` | Image PHP-FPM 8.5.13 avec Composer 2 et les extensions manquantes : `pdo_mysql`, `gd`, `zip`, `intl`, `bcmath`, `pcntl`, `exif`. Les extensions `dom`/`lexbor`, `mbstring`, `xml`, `SimpleXML` etc. sont natives en PHP 8.5. |
| `.env.example` | Valeurs factices pour les versions/ports (`PHP_VERSION=8.5.13`, `NODE_VERSION=26.13.1`, `MYSQL_VERSION=8.4`, `VITE_PORT=5173`), l'application, MySQL, Redis, Mailpit et Sanctum. À copier vers `.env`. |
| `.gitignore` | Exclut `.env`, `vendor/`, `node_modules/`, `**/storage/logs/*`, `.phpunit.cache`, `playwright-report/`, `dist/`, `coverage/`, fichiers IDE/OS. |
| `backend/.gitkeep`, `frontend/.gitkeep`, `docs/adr/.gitkeep` | Conservent les dossiers vides dans Git en attendant les Phase 1 et suivantes. |
| `README.md` | Présentation, prérequis mis à jour (PHP 8.5.13, Node 26.13.1, MySQL 8.4), démarrage et commandes utiles. |
| `CHANGELOG.md` | Entrée `0.1.0` pour la Phase 0 et entrée `Unreleased` pour la mise à niveau de la chaîne d'outils. |
| `docs/phase0-commands.md` | Ce journal des commandes. |

---

## 3. État final de la Definition of Done (Phase 0)

| Critère de la DoD (ROADMAP §8) | État | Preuve |
|---|---|---|
| `docker compose up -d` démarre | ✅ | Commandes 40, 46 et 47 : `php`, `node`, `mysql`, `redis`, `mailpit` en état `Up`, MySQL `healthy`. |
| `php -v` renvoie la version attendue | ✅ | Commande 4 (hôte : 8.5.13) et commande 48 (conteneur : 8.5.13). |
| `composer -V` renvoie la version attendue | ✅ | Commandes 5 et 48 : Composer 2.11.3. |
| `node -v` renvoie la version attendue | ✅ | Commande 38 (hôte : v26.13.1) et commande 48 (conteneur `node` : v26.13.1). |
| `mysql --version` renvoie la version attendue | ✅ (via Docker) | Commande 48 : MySQL 8.4.13 (`mysql:8.4`). Sur l'hôte, le client est encore MariaDB 13 (voir §4). |
| `.env` n'est pas suivi par Git | ✅ | Commandes 16, 18, 20 et 51 : règle `.gitignore:2:.env` ; aucun `.env` réel n'a été créé. |

Commandes utiles **non exécutées** car non nécessaires à la validation : `docker compose logs -f` (journal en continu, utile en cas de panne) et `cp .env.example .env` (facultatif : tant que `.env` n'existe pas, Compose utilise les valeurs par défaut `${VAR:-...}` définies dans `docker-compose.yml`).

---

## 4. Écarts constatés par rapport à la DoD

| Attendu (ROADMAP / demande) | Observé | Action |
|---|---|---|
| PHP 8.5.13 sur l'hôte et dans Docker | 8.5.13 partout (commandes 4 et 48) | Conforme. Le Dockerfile a été adapté aux extensions natives de PHP 8.5. |
| Node v26.13.1 sur l'hôte et dans Docker | v26.13.1 partout (commandes 38 et 48) ; service `node` dédié | Conforme. npm 11.21.3 sur l'hôte, 11.20.0 dans l'image officielle. |
| MySQL 8.4 dans Docker | MySQL 8.4.13, conteneur `healthy` (commande 48) | Conforme. L'ancien volume de données créé avec MySQL 8.0.46 a été réutilisé : MySQL 8.4 a démarré normalement. |
| Client `mysql --version` sur l'hôte | MariaDB 13.0.2 (client 15.2) | DoD validée avec `docker compose exec mysql mysql --version`. Installer un client MySQL 8.4 local si la commande hôte doit aussi afficher 8.x. |
| Extension PHP `gd` | Absente sur l'hôte, présente dans le conteneur (commande 49) | Aucune action locale requise pour travailler dans le conteneur. |
| `--default-authentication-plugin=mysql_native_password` | Option supprimée de `docker-compose.yml` (commande 39) | Nécessaire : cette option n'est plus prise en charge par MySQL 8.4. |
| `docker compose up -d` démarre | Démon Docker arrêté au départ | Docker Desktop lancé par la commande 21 ; les cinq conteneurs sont `Up` (commande 47). |

---

## 5. Commandes d'installation de référence (non exécutées ici)

Les outils étaient déjà présents ; seules les commandes de mise à niveau de Node et des images Docker ont été exécutées (voir §1). Ces commandes servent de référence si un environnement neuf doit être préparé (Windows, winget) :

```powershell
winget install --id PHP.PHP.8.5 -e
winget install --id Composer.Composer -e
winget install --id OpenJS.NodeJS.LTS --exact --version 26.13.1 -e
winget install --id Oracle.MySQL -e          # client local facultatif (8.x recommandé)
winget install --id Git.Git -e
winget install --id Docker.DockerDesktop -e
```

Après installation, vérifier avec `php -v`, `composer -V`, `node -v`, `mysql --version`, `git --version` et `docker compose version`.

---

## 6. Commandes Git de livraison

Ces commandes publient le travail de la Phase 0 sur la branche dédiée `hssi`.

| # | Commande exécutée | Description | Résultat / observation |
|---|---|---|---|
| 52 | `git status --short --branch; git remote -v; git branch --show-current; git config user.name; git config user.email` | Vérifie l'état du dépôt, le distant `origin`, la branche courante et l'identité Git avant toute modification. | `main...origin/main`, distant `https://github.com/ayoube-hssi/fullstack.git`, identité `ayoube-hssi <hssi.ayoube@gmail.com>`. Seuls les fichiers de la Phase 0 sont en attente ; aucun `.env`. |
| 53 | `git checkout -b hssi` | Crée la branche `hssi` à partir de `main` et bascule dessus. | `Switched to a new branch 'hssi'`. |
| 54 | `git add .; git status --short` | Indexe tous les fichiers de la Phase 0 puis vérifie la liste exacte des fichiers indexés. | 10 fichiers ajoutés : `.env.example`, `.gitignore`, `CHANGELOG.md`, `README.md`, `backend/.gitkeep`, `docker-compose.yml`, `docker/php/Dockerfile`, `docs/adr/.gitkeep`, `docs/phase0-commands.md`, `frontend/.gitkeep`. **Aucun `.env` indexé.** |
| 55 | `git commit -m "feat: bootstrap Phase 0 Docker environment" -m "Pin Node 26.13.1, PHP 8.5.13 and MySQL 8.4; add dedicated node service and command journal."` | Crée le commit contenant tout l'environnement reproductible de la Phase 0. | Commit créé sur `hssi` avec les 10 fichiers indexés. |
| 56 | `git push -u origin hssi` | Publie la branche `hssi` sur GitHub et configure le suivi avec `origin/hssi`. | Branche `hssi` poussée vers `origin` et branche locale liée au distant. |
