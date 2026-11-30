# Base de données — schéma et règles

**Phase :** 2 — Base de données et migrations  
**SGBD :** MySQL 8.4 (`utf8mb4` / `utf8mb4_unicode_ci`)  
**Base :** `events` (conteneur Docker `mysql`)  
**Migrations :** `backend/database/migrations/`  
**Jeu de démonstration :** `backend/database/seeders/DatabaseSeeder.php`

Le schéma est reproduit à l'identique avec `php artisan migrate:fresh --seed`. Les noms de tables et de colonnes restent en anglais ; seules les données et les libellés visibles sont en français.

---

## 1. Modèle conceptuel (Mermaid)

```mermaid
erDiagram
    USERS ||--o{ EVENTS : "organise"
    USERS ||--o{ REGISTRATIONS : "effectue"
    CATEGORIES ||--o{ EVENTS : "classe"
    EVENTS ||--o{ REGISTRATIONS : "recoit"

    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string phone
        string statut
        string password
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id PK
        string nom UK
        string slug UK
        text description
        timestamp created_at
        timestamp updated_at
    }

    EVENTS {
        bigint id PK
        string slug UK
        string title
        text description
        datetime starts_at
        datetime ends_at
        datetime registration_deadline
        string location
        int capacity
        int reserved_count
        string status
        string cover_path
        bigint organizer_id FK
        bigint category_id FK
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    REGISTRATIONS {
        bigint id PK
        bigint event_id FK
        bigint user_id FK
        string status
        timestamp registered_at
        timestamp cancelled_at
        string cancellation_reason
        timestamp checked_in_at
        timestamp created_at
        timestamp updated_at
    }
```

---

## 2. Tables

### 2.1 `users` (extension de la table Laravel)

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, auto-increment |
| `name` | `VARCHAR(255)` | NOT NULL |
| `email` | `VARCHAR(255)` | UNIQUE, NOT NULL |
| `email_verified_at` | `TIMESTAMP` | NULL |
| `phone` | `VARCHAR(20)` | NULL — ajouté en Phase 2 |
| `statut` | `ENUM('actif','suspendu')` | NOT NULL, défaut `actif` — ajouté en Phase 2 |
| `password` | `VARCHAR(255)` | NOT NULL, haché par Laravel |
| `remember_token` | `VARCHAR(100)` | NULL |
| `created_at`, `updated_at` | `TIMESTAMP` | NULL |

La colonne `statut` sert à la modération des comptes. Les rôles `admin`, `organisateur` et `participant` seront ajoutés par `spatie/laravel-permission` en Phase 4, pas par une colonne `role`.

### 2.2 `categories`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK |
| `nom` | `VARCHAR(100)` | UNIQUE, NOT NULL |
| `slug` | `VARCHAR(120)` | UNIQUE, NOT NULL |
| `description` | `TEXT` | NULL |
| `created_at`, `updated_at` | `TIMESTAMP` | NULL |

### 2.3 `events`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK |
| `slug` | `VARCHAR(180)` | UNIQUE, NOT NULL |
| `title` | `VARCHAR(180)` | NOT NULL |
| `description` | `TEXT` | NOT NULL |
| `starts_at` | `DATETIME` | NOT NULL |
| `ends_at` | `DATETIME` | NOT NULL, doit être `> starts_at` (validation + métier) |
| `registration_deadline` | `DATETIME` | NOT NULL, doit être `<= starts_at` (validation) |
| `location` | `VARCHAR(255)` | NOT NULL |
| `capacity` | `INT UNSIGNED` | NOT NULL, `>= 1` (validation + métier) |
| `reserved_count` | `INT UNSIGNED` | NOT NULL, défaut `0`, doit rester `<= capacity` |
| `status` | `ENUM('draft','published','cancelled','completed')` | NOT NULL, défaut `draft` |
| `cover_path` | `VARCHAR(255)` | NULL |
| `organizer_id` | `BIGINT UNSIGNED` | FK → `users.id`, `ON DELETE RESTRICT` |
| `category_id` | `BIGINT UNSIGNED` | FK → `categories.id`, NULL, `ON DELETE SET NULL` |
| `created_at`, `updated_at` | `TIMESTAMP` | NULL |
| `deleted_at` | `TIMESTAMP` | NULL — suppression logique |

### 2.4 `registrations`

| Colonne | Type | Contraintes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK |
| `event_id` | `BIGINT UNSIGNED` | FK → `events.id`, `ON DELETE CASCADE` |
| `user_id` | `BIGINT UNSIGNED` | FK → `users.id`, `ON DELETE CASCADE` |
| `status` | `ENUM('confirmed','cancelled','waitlisted')` | NOT NULL, défaut `confirmed` |
| `registered_at` | `TIMESTAMP` | NOT NULL, défaut `CURRENT_TIMESTAMP` |
| `cancelled_at` | `TIMESTAMP` | NULL |
| `cancellation_reason` | `VARCHAR(255)` | NULL |
| `checked_in_at` | `TIMESTAMP` | NULL — prévu pour la V2 |
| `created_at`, `updated_at` | `TIMESTAMP` | NULL |

---

## 3. Index et contraintes d'intégrité

| Table | Contrainte | Rôle |
|---|---|---|
| `users` | `UNIQUE(email)` | Empêche deux comptes avec le même e-mail |
| `categories` | `UNIQUE(nom)` | Unicité du libellé |
| `categories` | `UNIQUE(slug)` | Unicité de l'URL |
| `events` | `UNIQUE(slug)` | Unicité de l'URL publique |
| `events` | `INDEX(status, starts_at)` | Listing public filtré par statut et date |
| `events` | `INDEX(registration_deadline)` | Jobs de rappel / clôture |
| `events` | `INDEX(organizer_id)` | Événements d'un organisateur (créé par la FK) |
| `events` | `INDEX(category_id)` | Filtre par catégorie (créé par la FK) |
| `events` | FK `organizer_id → users.id` | `RESTRICT` : un organisateur référencé ne peut pas être supprimé |
| `events` | FK `category_id → categories.id` | `SET NULL` : la catégorie peut être supprimée sans perdre l'événement |
| `registrations` | `UNIQUE(event_id, user_id)` | Empêche le doublon d'inscription |
| `registrations` | `INDEX(user_id, status)` | « Mes inscriptions » |
| `registrations` | `INDEX(event_id, status)` | Participants d'un événement |
| `registrations` | FK `event_id → events.id` | `CASCADE` |
| `registrations` | FK `user_id → users.id` | `CASCADE` |

Les clés étrangères sont actives par défaut dans MySQL 8.4 (`FOREIGN_KEY_CHECKS=1`) et dans la connexion SQLite de test (`foreign_key_constraints = true`).

---

## 4. Règles métier critiques

| Règle | Implémentation prévue |
|---|---|
| **R1 — ne pas dépasser la capacité** | `DB::transaction()` + `Event::lockForUpdate()` + comptage des `confirmed` + incrément de `reserved_count` (Phase 6) |
| **R2 — pas de doublon** | Contrainte `UNIQUE(event_id, user_id)` + réactivation d'une inscription `cancelled` |
| **R3 — deadline respectée** | `registration_deadline >= now()` vérifié côté serveur dans l'Action (Phase 6) |
| **R4 — seulement les événements publiés** | `status = published` requis pour `RegisterParticipant` |
| **R5 — annulation libère une place** | `CancelRegistration` décrémente `reserved_count` dans la même transaction |
| **R6 — pas de suppression physique des inscriptions** | Passage à `status = cancelled`, jamais de `DELETE` applicatif |
| **R7 — publications contrôlées** | Machine à états `draft → published → completed`, `cancelled` terminal, retour `published → draft` interdit |
| **R8 — événement passé non modifiable** | `EventPolicy::update()` refuse si `ends_at < now()` sauf admin |

`reserved_count` est une colonne dénormalisée. La source de vérité reste le nombre de `registrations` au statut `confirmed`. Le job `ReconcileCapacity` (Phase 6) contrôlera et corrigera l'écart.

---

## 5. Jeu de données de démonstration

Exécution :

```bash
docker compose exec php php artisan migrate:fresh --seed
```

Résultat vérifié :

| Donnée | Quantité |
|---|---|
| Utilisateurs | 34 (1 admin, 3 organisateurs, 30 participants dont 1 suspendu) |
| Catégories | 5 (Musique, Sport, Conférence, Atelier, Culture) |
| Événements | 20 |
| — `published` | 10 (dont 4 complets) |
| — `draft` | 3 |
| — `cancelled` | 3 |
| — `completed` (passés) | 4 |
| Inscriptions | 148 |
| — `confirmed` | 142 |
| — `cancelled` | 6 |
| — `waitlisted` | 0 |

Comptes de démonstration (mot de passe : `password`) :

| Rôle prévu | Nom | E-mail |
|---|---|---|
| Admin | Admin Événements | `admin@evenements.test` |
| Organisateur | Camille Martin | `organisateur1@evenements.test` |
| Organisateur | Nicolas Bernard | `organisateur2@evenements.test` |
| Organisateur | Sophie Dubois | `organisateur3@evenements.test` |
| Participants | 30 comptes générés | e-mails Faker (`@example.*`) |

Les rôles seront réellement attribués en Phase 4. Les comptes existent dès la Phase 2 pour que les tests et les écrans puissent s'appuyer sur un jeu stable.

Le seeder garantit que `events.reserved_count` est égal au nombre de `registrations` au statut `confirmed` pour chaque événement.

---

## 6. Vérifications utiles

```bash
# État des migrations
docker compose exec php php artisan migrate:status

# Contraintes réellement créées par MySQL
docker compose exec mysql mysql -uevents -psecret events -E \
  -e "SHOW CREATE TABLE users; SHOW CREATE TABLE categories; SHOW CREATE TABLE events; SHOW CREATE TABLE registrations;"

# Répartition des statuts
docker compose exec mysql mysql -uevents -psecret events \
  -e "SELECT status, COUNT(*) FROM events GROUP BY status; SELECT status, COUNT(*) FROM registrations GROUP BY status;"

# Incohérences éventuelles entre reserved_count et les inscriptions confirmées
docker compose exec mysql mysql -uevents -psecret events \
  -e "SELECT e.id, e.title, e.capacity, e.reserved_count, COUNT(r.id) AS confirmed FROM events e LEFT JOIN registrations r ON r.event_id = e.id AND r.status = 'confirmed' GROUP BY e.id, e.title, e.capacity, e.reserved_count HAVING e.reserved_count <> COUNT(r.id);"
```

Une requête d'incohérence qui ne retourne aucune ligne confirme que le jeu de données est cohérent.
