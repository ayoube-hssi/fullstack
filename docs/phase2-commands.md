# Phase 2 — Journal des commandes exécutées

**Date :** 2026-11-30  
**Branche :** `hssi`  
**Répertoire de travail :** `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack`  
**Shell :** PowerShell (Windows), commandes Artisan/MySQL exécutées dans les conteneurs Docker  
**Objectif (ROADMAP §8) :** schéma relationnel complet, cohérent et reproductible.

> Ce fichier liste les commandes réellement exécutées pendant la Phase 2, avec leur description et le résultat observé.

---

## 1. Commandes exécutées

### 1. Vérification des conteneurs

```bash
docker compose ps --format "table {{.Name}}\t{{.Status}}"
```

**Description :** vérifie que les services `php`, `node`, `mysql`, `redis` et `mailpit` sont démarrés avant de modifier le schéma.  
**Résultat :** les cinq conteneurs sont `Up`, MySQL et Mailpit sont `healthy`.

### 2. État initial des migrations

```bash
docker compose exec -w /var/www php php artisan migrate:status
```

**Description :** relève les migrations déjà appliquées à la fin de la Phase 1.  
**Résultat :** 4 migrations `Ran` (`users`, `cache`, `jobs`, `personal_access_tokens`).

### 3. Version du serveur MySQL

```bash
docker compose exec mysql mysql --version
```

**Description :** confirme la version cible du SGBD.  
**Résultat :** `mysql Ver 8.4.13 for Linux on x86_64 (MySQL Community Server - GPL)`.

### 4. Génération des migrations

```bash
docker compose exec -w /var/www php php artisan make:migration create_categories_table
docker compose exec -w /var/www php php artisan make:migration add_fields_to_users_table
docker compose exec -w /var/www php php artisan make:migration create_events_table
docker compose exec -w /var/www php php artisan make:migration create_registrations_table
```

**Description :** génère les quatre squelettes de migration.  
**Résultat :** fichiers créés avec les horodatages `2026_11_30_185210` (catégories), `185218` (utilisateurs), `185227` (événements) et `185235` (inscriptions).

### 4 bis. Réorganisation de l'ordre des migrations

```powershell
Rename-Item "backend/database/migrations/2026_11_30_185210_create_categories_table.php" "2026_11_30_185220_create_categories_table.php"
Rename-Item "backend/database/migrations/2026_11_30_185218_add_fields_to_users_table.php" "2026_11_30_185210_add_fields_to_users_table.php"
Rename-Item "backend/database/migrations/2026_11_30_185220_create_categories_table.php" "2026_11_30_185218_create_categories_table.php"
Get-ChildItem "backend/database/migrations" -Name
```

**Description :** applique l'ordre demandé par la ROADMAP : `users` (extension) → `categories` → `events` → `registrations`.  
**Résultat :** ordre final `185210_add_fields_to_users_table`, `185218_create_categories_table`, `185227_create_events_table`, `185235_create_registrations_table`.

### 5. Génération des modèles Eloquent

```bash
docker compose exec -w /var/www php php artisan make:model Category
docker compose exec -w /var/www php php artisan make:model Event
docker compose exec -w /var/www php php artisan make:model Registration
```

**Description :** crée les modèles `Category`, `Event` et `Registration`.  
**Résultat :** `app/Models/Category.php`, `Event.php` et `Registration.php` créés.

### 6. Génération des factories

```bash
docker compose exec -w /var/www php php artisan make:factory CategoryFactory --model=Category
docker compose exec -w /var/www php php artisan make:factory EventFactory --model=Event
docker compose exec -w /var/www php php artisan make:factory RegistrationFactory --model=Registration
```

**Description :** crée les factories associées aux trois modèles.  
**Résultat :** `database/factories/CategoryFactory.php`, `EventFactory.php` et `RegistrationFactory.php` créés.

### 7. Écriture des migrations

**Description :** remplace les squelettes par le schéma de la ROADMAP §6 :

- `users` : ajout de `phone` (`VARCHAR(20)`, NULL) et `statut` (`ENUM('actif','suspendu')`, défaut `actif`).
- `categories` : `nom` et `slug` uniques, `description` nullable.
- `events` : slug unique, dates, capacité, `reserved_count`, statut, couverture, FK organisateur/catégorie, soft deletes, index `(status, starts_at)` et `registration_deadline`.
- `registrations` : FK événement/utilisateur, statut, dates, motif d'annulation, `UNIQUE(event_id, user_id)`, index `(user_id, status)` et `(event_id, status)`.

**Résultat :** migrations prêtes, aucune commande shell supplémentaire (édition via l'outil d'écriture de fichiers).

### 8. Écriture des modèles

**Description :** ajoute les attributs `Fillable`, les casts de dates, les relations et les helpers :

- `Category::events()`.
- `Event::organizer()`, `category()`, `registrations()`, `confirmedRegistrations()`, `remainingPlaces()` et `SoftDeletes`.
- `Registration::event()`, `user()`.
- `User::organizedEvents()`, `registrations()`, champs `phone` et `statut` dans `Fillable`.

**Résultat :** modèles prêts pour les Actions et Resources des phases suivantes.

### 9. Écriture des factories

**Description :** définit des données réalistes en français et les états utiles :

- `CategoryFactory` : nom/slug uniques.
- `EventFactory` : dates cohérentes, états `published`, `cancelled`, `completed`, `past`, `full`.
- `RegistrationFactory` : états `cancelled` et `waitlisted`.

**Résultat :** factories utilisables par les seeders et les tests.

### 10. Écriture du seeder

**Description :** remplace le seeder Laravel par défaut par un jeu de démonstration transactionnel :

- 1 admin, 3 organisateurs, 30 participants (dont 1 suspendu) ;
- 5 catégories ;
- 20 événements : 10 publiés (4 complets), 3 brouillons, 3 annulés, 4 terminés/passés ;
- 148 inscriptions : 142 confirmées et 6 annulées ;
- `events.reserved_count` aligné sur le nombre d'inscriptions confirmées ;
- graine Faker fixe (`20261130`) pour un jeu reproductible.

**Résultat :** `DatabaseSeeder` prêt. La commande `make:seeder DatabaseSeeder` n'a pas été relancée car le fichier existait déjà depuis la Phase 1.

### 11. Ajout du test de schéma

**Description :** crée `tests/Feature/Database/SchemaAndSeedTest.php` avec `RefreshDatabase` :

- couverture des quatre statuts d'événement ;
- cohérence `reserved_count` / inscriptions confirmées ;
- unicité `(event_id, user_id)` ;
- intégrité de la FK `organizer_id`.

**Résultat :** 4 tests de schéma ajoutés.

### 12. Recréation complète et chargement des données

```bash
docker compose exec -w /var/www php php artisan migrate:fresh --seed
```

**Description :** supprime toutes les tables, rejoue les migrations depuis zéro et exécute le seeder.  
**Résultat :**

```text
Dropping all tables .......................................... DONE
0001_01_01_000000_create_users_table ......................... DONE
0001_01_01_000001_create_cache_table ......................... DONE
0001_01_01_000002_create_jobs_table .......................... DONE
2026_11_29_163907_create_personal_access_tokens_table ........ DONE
2026_11_30_185210_add_fields_to_users_table .................. DONE
2026_11_30_185218_create_categories_table ..................... DONE
2026_11_30_185227_create_events_table ........................ DONE
2026_11_30_185235_create_registrations_table ................. DONE

Jeu de données créé : 34 utilisateurs, 5 catégories, 20 événements, 148 inscriptions (admin : admin@evenements.test).
```

### 13. Vérification des contraintes MySQL

```bash
docker compose exec mysql mysql -uevents -psecret events -E \
  -e "SHOW CREATE TABLE users; SHOW CREATE TABLE categories; SHOW CREATE TABLE events; SHOW CREATE TABLE registrations;"
```

**Description :** affiche le `CREATE TABLE` réellement généré par MySQL 8.4.  
**Résultat :** présence confirmée de :

- `UNIQUE(users.email)` ;
- `UNIQUE(categories.nom)`, `UNIQUE(categories.slug)` ;
- `UNIQUE(events.slug)`, index `(status, starts_at)`, index `registration_deadline` ;
- FK `events.organizer_id → users.id ON DELETE RESTRICT` ;
- FK `events.category_id → categories.id ON DELETE SET NULL` ;
- `UNIQUE(registrations.event_id, registrations.user_id)` ;
- indexes `(user_id, status)` et `(event_id, status)` ;
- FK `registrations.event_id → events.id ON DELETE CASCADE` ;
- FK `registrations.user_id → users.id ON DELETE CASCADE`.

Toutes les tables utilisent `utf8mb4` / `utf8mb4_unicode_ci`.

### 14. Vérification des statuts et de la cohérence des places

```bash
docker compose exec mysql mysql -uevents -psecret events -e "
SELECT status, COUNT(*) AS total FROM events GROUP BY status ORDER BY status;
SELECT status, COUNT(*) AS total FROM registrations GROUP BY status ORDER BY status;
SELECT (SELECT COUNT(*) FROM users) AS users,
       (SELECT COUNT(*) FROM categories) AS categories,
       (SELECT COUNT(*) FROM events) AS events,
       (SELECT COUNT(*) FROM registrations) AS registrations;
SELECT e.id, e.title, e.capacity, e.reserved_count, COUNT(r.id) AS confirmed
FROM events e
LEFT JOIN registrations r ON r.event_id = e.id AND r.status = 'confirmed'
GROUP BY e.id, e.title, e.capacity, e.reserved_count
HAVING e.reserved_count <> COUNT(r.id);
SELECT event_id, user_id, COUNT(*) AS duplicates
FROM registrations
GROUP BY event_id, user_id
HAVING duplicates > 1;
SELECT title, capacity, reserved_count
FROM events
WHERE reserved_count = capacity
ORDER BY capacity;
"
```

**Description :** contrôle la répartition des statuts, l'absence de doublons et l'égalité entre `reserved_count` et le nombre réel d'inscriptions confirmées.  
**Résultat :**

```text
events.status       : draft 3, published 10, cancelled 3, completed 4
registrations.status: confirmed 142, cancelled 6
totaux              : 34 users, 5 categories, 20 events, 148 registrations
incohérences        : aucune ligne retournée
doublons            : aucune ligne retournée
événements complets : Concert de jazz au parc (5/5), Atelier cuisine durable (8/8),
                      Tournoi de football amateur (10/10), Conférence cybersécurité (12/12)
```

> Le terminal Windows affiche certains accents en `?` dans la sortie MySQL (`Conf?rence cybers?curit?`) à cause de la page de code de la console. Les données stockées sont bien en `utf8mb4` et les accents sont corrects dans la base.

### 15. Formatage du code PHP

```bash
docker compose exec -w /var/www php ./vendor/bin/pint
```

**Description :** applique le style Laravel/Pint à tous les fichiers PHP.  
**Résultat :** `PASS — 51 files`.

### 16. Tests backend

```bash
docker compose exec -w /var/www php php artisan test
```

**Description :** exécute les tests Unit et Feature.  
**Résultat :** `8 passed (82 assertions)` :

- 2 tests Phase 1 (`/up`, 401 JSON) ;
- 4 tests Phase 2 (`SchemaAndSeedTest`) ;
- 2 tests d'exemple Laravel.

### 16 bis. Incident — les tests vidaient la base MySQL

**Symptôme :** après `migrate:fresh --seed` (34 / 5 / 20 / 148), un premier passage de `php artisan test` laissait la base `events` vide (0 / 0 / 0 / 0). `RefreshDatabase` ciblait MySQL au lieu de SQLite.

**Cause :** `docker-compose.yml` injecte `DB_CONNECTION=mysql`, `DB_DATABASE=events`, etc. dans le conteneur `php`. PHP tourne avec `variables_order=EGPCS`, donc ces variables sont présentes dans `$_ENV`, et `env()` lit `$_ENV` avant `getenv()`. Les valeurs de `phpunit.xml` n'étaient appliquées qu'à `getenv()`, pas à `$_ENV`.

```bash
docker compose exec -T -w /var/www php php -r 'var_dump(ini_get("variables_order"), isset($_ENV["DB_CONNECTION"]), $_SERVER["DB_CONNECTION"] ?? null, getenv("DB_CONNECTION"));'
```

**Résultat :** `variables_order = "EGPCS"`, `$_ENV["DB_CONNECTION"] = "mysql"`, `getenv("DB_CONNECTION") = "mysql"`.

Un test de diagnostic temporaire a confirmé l'écart après le forçage PHPUnit :

```text
default  => "mysql"
driver   => "mysql"
database => "events"
env      => "mysql"
getenv   => "sqlite"
```

**Correction :**

1. `backend/phpunit.xml` : ajout de `force="true"` sur `DB_CONNECTION`, `DB_DATABASE` et `DB_URL`.
2. `backend/tests/TestCase.php` : dans `setUp()`, avant le démarrage de l'application, les variables de test sont écrites dans `putenv()`, `$_ENV` et `$_SERVER` :

```php
putenv('DB_CONNECTION=sqlite');
$_ENV['DB_CONNECTION'] = 'sqlite';
$_SERVER['DB_CONNECTION'] = 'sqlite';
```

**Vérification de l'isolation :**

```bash
docker compose exec -T -w /var/www php php artisan migrate:fresh --seed
docker compose exec -T -w /var/www php php artisan test
docker compose exec -T mysql mysql -uevents -psecret events -N -e "SELECT CONCAT('users=',(SELECT COUNT(*) FROM users),' categories=',(SELECT COUNT(*) FROM categories),' events=',(SELECT COUNT(*) FROM events),' registrations=',(SELECT COUNT(*) FROM registrations));"
```

**Résultat :**

- seeder : 34 utilisateurs, 5 catégories, 20 événements, 148 inscriptions ;
- tests : `8 passed (82 assertions)` avec `default = sqlite`, `driver = sqlite`, `database = :memory:` ;
- base MySQL après les tests : `users=34 categories=5 events=20 registrations=148`.

Les tests sont désormais isolés dans SQLite en mémoire et ne peuvent plus modifier la base de développement.

### 17. État final des migrations

```bash
docker compose exec -w /var/www php php artisan migrate:status
```

**Description :** vérifie que les huit migrations sont appliquées après le `fresh`.  
**Résultat :** les 8 migrations sont `Ran` dans le batch `[1]`.

### 18. Écriture de la documentation

**Description :** rédaction/mise à jour via l'outil d'écriture de fichiers :

- `docs/database.md` : MCD Mermaid, tables, index, FK, règles R1–R8, jeu de données et commandes de vérification ;
- `backend/README.md` : Phase 2, schéma, seeder, commandes et résultat des tests ;
- `README.md` : état Phase 2, commande `migrate:fresh --seed`, lien vers `docs/database.md` ;
- `CHANGELOG.md` : entrées Phase 2 ;
- `docs/phase2-commands.md` : ce journal.

**Résultat :** documentation à jour.

### 19. Commandes Git

| # | Commande | Description | Résultat |
|---|---|---|---|
| 19 | `git status --short; git diff --stat` | Vérifie les fichiers modifiés et non suivis avant indexation. | 7 fichiers modifiés et 20 créations (migrations, modèles, factories, tests, documentation). |
| 20 | `git diff --check` | Détecte les erreurs d'espacement. | Seuls des espaces de fin de ligne Markdown (sauts de ligne volontaires) sont signalés dans `backend/README.md` ; les autres fichiers sont propres. |
| 21 | `git add -A` | Indexe toutes les modifications de la Phase 2. | 20 fichiers ajoutés au prochain commit. |
| 22 | `git commit -m "feat: complete Phase 2 database schema and seed data" -m "..."` | Crée le commit de la Phase 2 sur `hssi`. | Commit `f86e598` : 20 fichiers modifiés, 1 454 insertions, 19 suppressions. |
| 23 | `git push origin hssi` | Publie le commit sur la branche distante `hssi`. | `6e816e5..f86e598  hssi -> hssi` : push réussi vers `https://github.com/ayoube-hssi/fullstack.git`. |
| 24 | `git status --short --branch; git log -3 --oneline` | Vérification finale : arbre de travail propre et ordre des commits. | Branche `hssi` synchronisée avec `origin/hssi`, aucun fichier en attente ; `f86e598` au-dessus de `6e816e5`. |

---

## 2. Fichiers créés ou modifiés

| Fichier | Rôle |
|---|---|
| `backend/database/migrations/2026_11_30_185210_add_fields_to_users_table.php` | Ajout de `phone` et `statut` à `users`. |
| `backend/database/migrations/2026_11_30_185218_create_categories_table.php` | Table `categories`, unicité `nom` / `slug`. |
| `backend/database/migrations/2026_11_30_185227_create_events_table.php` | Table `events`, FK, index, soft deletes. |
| `backend/database/migrations/2026_11_30_185235_create_registrations_table.php` | Table `registrations`, unicité et FK. |
| `backend/app/Models/Category.php` | Modèle et relation `events()`. |
| `backend/app/Models/Event.php` | Modèle, relations, casts, soft deletes, `remainingPlaces()`. |
| `backend/app/Models/Registration.php` | Modèle et relations `event()` / `user()`. |
| `backend/app/Models/User.php` | Relations `organizedEvents()` / `registrations()`, champs `phone` / `statut`. |
| `backend/database/factories/CategoryFactory.php` | Données de catégorie. |
| `backend/database/factories/EventFactory.php` | Données d'événement et états métier. |
| `backend/database/factories/RegistrationFactory.php` | Données d'inscription et états annulé / liste d'attente. |
| `backend/database/seeders/DatabaseSeeder.php` | Jeu de démonstration complet et reproductible. |
| `backend/tests/Feature/Database/SchemaAndSeedTest.php` | Tests de schéma, de cohérence et de contraintes. |
| `backend/phpunit.xml` | Variables `DB_*` forcées (`force="true"`) pour les tests. |
| `backend/tests/TestCase.php` | Force SQLite en mémoire avant le démarrage de l'application. |
| `docs/database.md` | Documentation du MCD et des règles. |
| `docs/phase2-commands.md` | Ce journal. |
| `backend/README.md`, `README.md`, `CHANGELOG.md` | Documentation et suivi de version. |

---

## 3. Definition of Done (Phase 2)

| Critère de la DoD (ROADMAP §8) | État | Preuve |
|---|---|---|
| `migrate:fresh --seed` fonctionne | ✅ | Commande 12 : 8 migrations `DONE`, seeder `34 / 5 / 20 / 148`. |
| Les contraintes d'unicité sont présentes | ✅ | Commande 13 : `UNIQUE` sur `users.email`, `categories.nom`, `categories.slug`, `events.slug`, `registrations(event_id, user_id)`. |
| Les clés étrangères sont présentes | ✅ | Commande 13 : FK `RESTRICT`, `SET NULL` et `CASCADE` visibles dans `SHOW CREATE TABLE`. |
| Le jeu de données couvre tous les états métier | ✅ | Commande 14 : 10 publiés (4 complets), 3 brouillons, 3 annulés, 4 terminés/passés. |
| `reserved_count` reste cohérent | ✅ | Commande 14 : aucune incohérence entre `reserved_count` et les inscriptions confirmées. |
| Rollback complet testé | ✅ | Commande 12 : `Dropping all tables` puis rejeu intégral des migrations. |
| MCD documenté | ✅ | `docs/database.md` avec diagramme Mermaid. |
| Tests verts | ✅ | Commandes 16 et 16 bis : `8 passed (82 assertions)`, base MySQL intacte après les tests (`34 / 5 / 20 / 148`). |

---

## 4. Notes et écarts

| Point | Observation | Action / décision |
|---|---|---|
| `make:seeder DatabaseSeeder` | Le fichier existait déjà depuis la Phase 1. | Seeder édité directement ; commande non relancée pour éviter un écrasement interactif. |
| `CategoryFactory` | Non listée dans les commandes de la ROADMAP. | Ajoutée car elle est nécessaire pour les tests et cohérente avec les deux autres factories. |
| Rôles `admin` / `organisateur` / `participant` | La Phase 2 ne dispose pas encore de Spatie. | Les comptes sont créés avec des e-mails stables ; les rôles seront attribués en Phase 4. |
| `reserved_count` | Colonne dénormalisée. | Alignée sur les inscriptions confirmées par le seeder ; job `ReconcileCapacity` prévu en Phase 6. |
| Accents dans la console MySQL | La page de code Windows affiche `?`. | Données stockées en `utf8mb4` ; le problème est uniquement l'affichage du terminal. |
| Mot de passe MySQL en ligne de commande | Avertissement `Using a password on the command line interface can be insecure`. | Commande locale de diagnostic uniquement ; ne pas reproduire en production. |
| Isolation des tests | Docker injecte `DB_*` dans `$_ENV`, ce qui écrasait `phpunit.xml` et faisait tourner `RefreshDatabase` sur MySQL. | `force="true"` dans `phpunit.xml` + forçage de `$_ENV` / `$_SERVER` dans `tests/TestCase.php` ; les tests utilisent SQLite `:memory:`. |
