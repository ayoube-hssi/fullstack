# API — Événements (v1)

**Version :** `v1`  
**Préfixe :** `/api/v1`  
**Format :** [JSON:API](https://jsonapi.org/) (`application/vnd.api+json`)  
**Langue :** messages d'erreur et libellés en français  

> Ce document décrit les endpoints réellement exposés par le backend Laravel.
> La référence route-par-route générée automatiquement est disponible via Scribe :
> - UI locale : `http://localhost:8000/docs`
> - OpenAPI : [`docs/openapi.yaml`](openapi.yaml)
> - Postman : [`docs/postman-collection.json`](postman-collection.json)
> Régénération : `docker compose exec php php artisan scribe:generate`

---

## 1. Conventions générales

### 1.1 En-têtes

| En-tête | Valeur |
|---|---|
| `Accept` | `application/vnd.api+json` (ou `application/json`) |
| `Content-Type` | `application/json` pour les requêtes JSON, `multipart/form-data` pour les uploads |
| `Authorization` | `Bearer <token>` lorsque l'authentification par token Sanctum est utilisée |

L'API accepte l'authentification Sanctum par cookie de session SPA (`statefulApi()`, CSRF) ou par token Bearer.

### 1.2 Réponse JSON:API

Une ressource a la forme suivante :

```json
{
  "data": {
    "type": "events",
    "id": "42",
    "attributes": {
      "slug": "concert-de-noel",
      "title": "Concert de Noël",
      "description": "Un concert festif pour toute la famille.",
      "starts_at": "2026-12-20T20:00:00+01:00",
      "ends_at": "2026-12-20T23:00:00+01:00",
      "registration_deadline": "2026-12-15T20:00:00+01:00",
      "location": "Paris, Salle Pleyel",
      "capacity": 120,
      "reserved_count": 0,
      "remaining_places": 120,
      "status": "published",
      "status_label": "Publié",
      "cover_path": "events/6f1c2e0a-7d7b-4a4e-9d4c-2b3f1a9e8c11.jpg",
      "cover_url": "http://localhost/storage/private/events/...?expiration=...&signature=...",
      "created_at": "2026-12-04T10:00:00+00:00",
      "updated_at": "2026-12-04T10:00:00+00:00",
      "deleted_at": null
    },
    "relationships": {
      "organizer": {
        "data": { "type": "users", "id": "2" }
      },
      "category": {
        "data": { "type": "categories", "id": "1" }
      }
    }
  }
}
```

- `data.relationships` est absent (`{}` en JSON) lorsque la relation n'a pas été chargée.
- `data.relationships.*.data` vaut `null` lorsque la relation est chargée mais vide (ex. pas de catégorie).
- Les dates sont sérialisées au format ISO 8601 (`toAtomString()`).
- `cover_url` est une URL signée valable **30 minutes**. Elle vaut `null` si aucune couverture n'est définie ou si l'URL ne peut pas être générée.

### 1.3 Ressources incluses

Les relations `organizer` et `category` sont chargées à la demande avec `?include=` :

```text
GET /api/v1/events?include=organizer,category
```

Les documents inclus sont renvoyés dans un tableau **racine** `included`, dédupliqué par couple `type:id` :

```json
{
  "data": [ ... ],
  "included": [
    {
      "type": "users",
      "id": "2",
      "attributes": {
        "name": "Organisateur Un",
        "email": "organisateur1@evenements.test",
        "phone": "+33600000001",
        "statut": "actif",
        "email_verified_at": "2026-12-01T09:00:00+00:00",
        "two_factor_enabled": false,
        "roles": ["organisateur"],
        "permissions": ["events.create", "events.update", "events.delete", "events.publish", "registrations.manage"],
        "created_at": "2026-11-01T09:00:00+00:00",
        "updated_at": "2026-11-01T09:00:00+00:00"
      }
    },
    {
      "type": "categories",
      "id": "1",
      "attributes": {
        "nom": "Musique",
        "slug": "musique",
        "description": "Concerts et spectacles musicaux."
      }
    }
  ]
}
```

Les includes autorisés sont uniquement `organizer` et `category` (profondeur ≤ 2). Toute autre valeur est ignorée.

### 1.4 Pagination

Les listes paginées renvoient les métadonnées sous `meta.pagination` et les liens de navigation à la racine :

```json
{
  "data": [ ... ],
  "links": {
    "first": "http://localhost/api/v1/events?page=1",
    "last": "http://localhost/api/v1/events?page=3",
    "prev": null,
    "next": "http://localhost/api/v1/events?page=2"
  },
  "meta": {
    "pagination": {
      "current_page": 1,
      "from": 1,
      "last_page": 3,
      "links": [ ... ],
      "path": "http://localhost/api/v1/events",
      "per_page": 15,
      "to": 15,
      "total": 42
    }
  }
}
```

`per_page` est borné entre **1 et 50** (valeur par défaut : **15**).

### 1.5 Format des erreurs

Toutes les erreurs API utilisent le format JSON:API :

```json
{
  "errors": [
    {
      "status": "422",
      "title": "Données invalides.",
      "detail": "Le champ titre est obligatoire.",
      "source": { "pointer": "/data/attributes/title" }
    }
  ]
}
```

| Situation | HTTP | `title` | `detail` |
|---|---|---|---|
| Non authentifié | `401` | `Authentification requise.` | `Authentification requise.` |
| Non autorisé / e-mail non vérifié | `403` | `Accès refusé.` | `Vous n'avez pas accès à cette ressource.` ou message de vérification |
| Événement absent ou brouillon public | `404` | `Ressource introuvable.` | `Événement introuvable.` |
| Validation | `422` | `Données invalides.` | message français, avec `source.pointer` |
| Transition de statut illégale | `409` | `Conflit métier.` | `Transition de statut invalide : … → …` |
| Trop de requêtes | `429` | — | en-tête `Retry-After` |

Le limiteur `api` s'applique à toutes les routes `/api/v1` : **60 requêtes par minute** par utilisateur/IP.

---

## 2. Authentification et profil

Ces routes sont fournies par Laravel Fortify et Sanctum.

| Méthode | Route | Accès | Description |
|---|---|---|---|
| `POST` | `/api/v1/register` | public | Créer un compte ; rôle `participant` par défaut et e-mail de vérification |
| `POST` | `/api/v1/login` | public | Connexion |
| `POST` | `/api/v1/logout` | authentifié | Déconnexion |
| `POST` | `/api/v1/forgot-password` | public | Envoyer un lien de réinitialisation |
| `POST` | `/api/v1/reset-password` | public | Définir un nouveau mot de passe |
| `GET` | `/api/v1/email/verify/{id}/{hash}` | lien signé | Vérifier l'adresse e-mail |
| `POST` | `/api/v1/email/verification-notification` | authentifié | Renvoyer l'e-mail de vérification |
| `POST` | `/api/v1/two-factor-challenge` | public | Résoudre le défi 2FA d'un compte administrateur |
| `GET` | `/api/v1/me` | authentifié | Profil courant avec rôles et permissions |
| `PATCH` | `/api/v1/me` | authentifié | Mettre à jour le profil (Fortify) |
| `PUT` | `/api/v1/me/password` | authentifié | Changer le mot de passe (Fortify) |

La gestion du second facteur (activation, QR code, codes de secours) reste exposée par Fortify sous `/api/v1/user/two-factor-*`.

> La création, la modification, la suppression, la publication et l'annulation d'un événement exigent un compte **authentifié, vérifié et disposant des permissions `events.*`**.

---

## 3. Événements

### 3.1 Statuts et transitions

| Valeur | Libellé | Transitions autorisées |
|---|---|---|
| `draft` | Brouillon | `published`, `cancelled` |
| `published` | Publié | `cancelled`, `completed` |
| `cancelled` | Annulé | — |
| `completed` | Terminé | — |

- La publication et l'annulation passent par la machine à états `TransitionEventStatus`.
- Une transition interdite renvoie **409 Conflit métier**.
- Seul un événement au statut `draft` peut être modifié via `PATCH`.
- Un événement dont la date de fin est passée est gelé pour son organisateur (règle R8) ; un administrateur conserve le droit de maintenance.

### 3.2 Liste publique — `GET /api/v1/events`

Accès : **public**. Seuls les événements **non brouillons** sont exposés.

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `q` | string | — | Recherche `LIKE` sur le titre, la description et le lieu |
| `category` | string | — | Slug **ou** identifiant numérique de catégorie |
| `category_id` | integer | — | Identifiant de catégorie (alias explicite) |
| `from` | date | — | `starts_at >= from` |
| `to` | date | — | `starts_at <= to` |
| `status` | enum | `published` | `published`, `cancelled` ou `completed`. `draft` renvoie une page vide |
| `organizer_id` | integer | — | Filtrer par organisateur |
| `available` | boolean | — | `true` : uniquement les événements avec `reserved_count < capacity` |
| `per_page` | integer | `15` | Taille de page, bornée à `1..50` |
| `page` | integer | `1` | Numéro de page |
| `sort` | string | `-starts_at` | `starts_at`, `created_at`, `title` ; préfixe `-` pour l'ordre décroissant |
| `include` | string | — | `organizer`, `category` |
| `fields[events]` | string | — | Fieldset sparse : `title,starts_at,location` |

Les alias `filter.status`, `filter.category`, `filter.search`, `filter.starts_after`, `filter.starts_before`, `filter.available`, `search`, `starts_after`, `starts_before` et `page.size` sont également acceptés.

**Réponse :** `200 OK`, collection paginée (voir §1.4).

**Exemple :**

```text
GET /api/v1/events?q=concert&category=musique&from=2026-12-01&to=2026-12-31&status=published&per_page=12&page=1&include=organizer,category&fields[events]=title,starts_at,location
```

### 3.3 Fiche publique — `GET /api/v1/events/{slug}`

Accès : **public**. L'événement est identifié par son **slug**.

- `?include=organizer,category` charge et expose les relations demandées.
- Un brouillon renvoie **404** (même s'il existe).
- Un événement supprimé logiquement renvoie **404**.

**Réponse :** `200 OK` avec un document `data` et, le cas échéant, `included`.

### 3.4 Créer un événement — `POST /api/v1/events`

Accès : **organisateur vérifié** avec la permission `events.create` (ou administrateur).  
Le statut initial est toujours `draft`.

Deux formats sont acceptés :

- `application/json` sans couverture ;
- `multipart/form-data` avec un fichier `cover`.

| Champ | Règle |
|---|---|
| `title` | requis, chaîne, max 180 |
| `description` | requis, chaîne |
| `starts_at` | requis, date, strictement après maintenant |
| `ends_at` | requis, date, strictement après `starts_at` |
| `registration_deadline` | requis, date, avant ou égal à `starts_at`, après maintenant |
| `location` | requis, chaîne, max 255 |
| `capacity` | requis, entier, entre 1 et 100 000 |
| `category_id` | optionnel, entier existant dans `categories` |
| `cover` | optionnel, fichier `jpeg`, `png` ou `webp`, max 2 Mo |

Le slug est généré automatiquement à partir du titre (`Str::slug`), avec un suffixe numérique en cas de collision (`mon-titre`, `mon-titre-2`, …). Un titre sans caractère exploitable donne le slug `evenement`.

La couverture est stockée sur le disque privé `private`, dans `events/<uuid>.<extension>` ; elle n'est jamais exposée directement. `cover_path` contient le chemin interne et `cover_url` l'URL signée temporaire.

**Réponse :** `201 Created`

```json
{
  "data": {
    "type": "events",
    "id": "42",
    "attributes": {
      "slug": "concert-de-noel",
      "title": "Concert de Noël",
      "status": "draft",
      "status_label": "Brouillon",
      "cover_path": "events/6f1c2e0a-...jpg",
      "cover_url": "http://localhost/storage/private/events/...?expiration=...&signature=..."
    },
    "relationships": {
      "organizer": { "data": { "type": "users", "id": "2" } },
      "category": { "data": null }
    }
  }
}
```

Codes d'erreur : `401` non authentifié, `403` non autorisé ou e-mail non vérifié, `422` validation.

### 3.5 Modifier un événement — `PATCH /api/v1/events/{id}`

Accès : **organisateur propriétaire** ou **administrateur**, avec la permission `events.update`.

- Seuls les événements au statut `draft` sont modifiables.
- La mise à jour est partielle : tous les champs de création sont facultatifs.
- Les règles de cohérence des dates sont évaluées avec les valeurs existantes fusionnées.
- Le slug n'est **régénéré que si le titre change**, et reste unique parmi les événements non supprimés et supprimés logiquement.
- Une nouvelle couverture remplace l'ancienne (l'ancien fichier est supprimé). `cover: null` n'efface pas la couverture existante.
- Un événement passé est refusé pour son organisateur (403).

**Réponse :** `200 OK` avec la ressource mise à jour.

### 3.6 Supprimer un événement — `DELETE /api/v1/events/{id}`

Accès : **organisateur propriétaire** ou **administrateur**, avec la permission `events.delete`.

Suppression **logique** (`SoftDeletes`, colonne `deleted_at`). La couverture n'est pas supprimée du disque.

**Réponse :** `204 No Content`.

### 3.7 Publier — `POST /api/v1/events/{id}/publish`

Accès : **organisateur propriétaire** ou **administrateur**, avec la permission `events.publish`.

Transition `draft → published`. Toute autre transition renvoie **409**.

**Réponse :** `200 OK` avec la ressource mise à jour (`status: published`, `status_label: Publié`).

### 3.8 Annuler — `POST /api/v1/events/{id}/cancel`

Accès : **organisateur propriétaire** ou **administrateur** (réutilise l'autorisation `publish`).

Transitions autorisées : `draft → cancelled` et `published → cancelled`. Toute autre transition renvoie **409**.

**Réponse :** `200 OK` avec la ressource mise à jour (`status: cancelled`, `status_label: Annulé`).

### 3.9 Récapitulatif des routes événements

| Méthode | Route | Accès | Succès |
|---|---|---|---|
| `GET` | `/api/v1/events` | public | `200` |
| `GET` | `/api/v1/events/{slug}` | public | `200` |
| `POST` | `/api/v1/events` | organisateur vérifié | `201` |
| `PATCH` | `/api/v1/events/{id}` | propriétaire / admin | `200` |
| `DELETE` | `/api/v1/events/{id}` | propriétaire / admin | `204` |
| `POST` | `/api/v1/events/{id}/publish` | propriétaire / admin | `200` |
| `POST` | `/api/v1/events/{id}/cancel` | propriétaire / admin | `200` |

---

## 4. Administration

Accès : **administrateur avec second facteur confirmé**.

| Méthode | Route | Description |
|---|---|---|
| `GET` | `/api/v1/admin/users` | Liste paginée des utilisateurs (`q`, `role`, `per_page`) |
| `PATCH` | `/api/v1/admin/users/{id}/role` | Remplacer le rôle (`admin`, `organisateur`, `participant`) |

```json
{
  "data": {
    "type": "users",
    "id": "7",
    "attributes": {
      "name": "Amina Diallo",
      "email": "amina@example.test",
      "roles": ["organisateur"],
      "permissions": ["events.create", "events.update", "events.delete", "events.publish", "registrations.manage"]
    }
  }
}
```

---

## 5. Notes d'implémentation

- **Aucune N+1** : les includes `organizer` (avec `roles.permissions` et `permissions`) et `category` sont chargés par eager loading conditionnel dans `EloquentEventRepository`. Un test de stabilité du nombre de requêtes le vérifie (`EventFilterTest`).
- **Filtres publics sûrs** : la liste publique impose le statut `published` par défaut et n'expose jamais de brouillon, même via `?status=draft` (page vide).
- **Sérialisation centralisée** : `EventResource` produit les attributs, relations, `included` et le fieldset sparse ; `EventCollection` ajoute `meta.pagination` et déduplique les documents inclus.
- **Erreurs françaises** : les messages de validation proviennent de `lang/fr/validation.php` ; le rendu JSON est centralisé dans `bootstrap/app.php` (401, 403, 404, 409, 422).
- **Couvertures privées** : disque `private` (`storage/app/private`, URL `/storage/private`), accès uniquement par URL signée de 30 minutes.

