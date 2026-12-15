# Recette & livraison — Phase 14

Date : 2026-12-15  
Périmètre : validation des fonctionnalités F1–F11 (ROADMAP §1.2) sur l'état local du projet.

## 1. Jeu de démonstration (prêt)

Le jeu est généré par `DatabaseSeeder` (`docker compose exec php php artisan migrate:fresh --seed`).  
Mot de passe commun (démo uniquement, à changer en production) : `password`.

### Comptes de démonstration

| Rôle | Nom | E-mail | Mot de passe | Statut |
|---|---|---|---|---|
| Admin | Admin Événements | `admin@evenements.test` | `password` | actif |
| Organisateur | Camille Martin | `organisateur1@evenements.test` | `password` | actif |
| Organisateur | Nicolas Bernard | `organisateur2@evenements.test` | `password` | actif |
| Organisateur | Sophie Dubois | `organisateur3@evenements.test` | `password` | actif |
| Participant | Inès Roche | `virginie.cousin@example.net` | `password` | actif |

> Comptes techniques de smoke test présents en base locale (à ne pas utiliser en démo publique) : `smoke.*@example.test`, `phase9.*@example.test`.

### Événements (tous les statuts)

Répartition constatée en base (`events`) : **3 brouillons, 12 publiés, 3 annulés, 4 terminés**.

| Statut | Exemples (slug) |
|---|---|
| Brouillon | `exposition-photo-en-plein-air`, `tournoi-dechecs`, `atelier-jardinage-urbain` |
| Publié (places dispo) | `nuit-de-la-lecture`, `rencontre-startup-et-innovation`, `festival-des-arts-urbains`, `course-solidaire-10-km`, `atelier-photographie-argentique`, `concert-acoustique-intimiste` |
| Publié (complet) | `concert-de-jazz-au-parc`, `tournoi-de-football-amateur`, `atelier-cuisine-durable`, `conference-cybersecurite` |
| Publié (smoke) | `evenement-accessibilite-clavier` (3 places, 0 inscrit), `et-qui-atque-3137` |
| Annulé | `concert-de-musique-electronique`, `conference-intelligence-artificielle`, `randonnee-decouverte` |
| Terminé | `atelier-calligraphie`, `tournoi-de-tennis-de-table`, `seminaire-gestion-de-projet`, `gala-de-fin-dannee` |

Preuve SQL (extrait) : voir `docs/phase14-commands.md` section 2.

## 2. Script de recette F1–F11

Lancer l'environnement : `docker compose up -d`, API `php artisan serve --host=0.0.0.0 --port=8000`, frontend `npm run dev` (Vite), Mailpit `http://localhost:8025`.

| ID | Scénario | Préconditions | Étapes | Résultat attendu | Statut / preuve |
|---|---|---|---|---|---|
| F1 | Inscription / connexion / déconnexion / mot de passe oublié | App lancée | 1) `/inscription` créer un compte 2) se connecter 3) se déconnecter 4) `/mot-de-passe-oublie` demander un lien 5) ouvrir le lien Mailpit et réinitialiser | Compte créé, session établie puis fermée, lien reset reçu, mot de passe modifié, messages FR | **Vérifié par tests** : `RegistrationTest`, `AuthenticationTest`, `PasswordResetTest` (Feature). |
| F2 | Vérification e-mail + politique mot de passe | Compte non vérifié / inscription | 1) s'inscrire avec mot de passe faible 2) constater le refus 3) s'inscrire correctement 4) tenter action protégée sans vérification 5) vérifier via lien | Refus mot de passe faible (règles Fortify), blocage tant que non vérifié (`verified`), accès après vérification | **Vérifié par tests** : `EmailVerificationTest`, `RegistrationTest` (validation). |
| F3 | CRUD événement + publication/annulation (soft delete) | Organisateur connecté, e-mail vérifié | 1) créer brouillon 2) modifier 3) publier 4) annuler/supprimer logiquement | Brouillon créé/modifiable, publication possible, annulation/suppression logique, contrôle d'accès owner/admin | **Vérifié par tests** : `EventApiTest` (store/update/publish/cancel/destroy, 401/403/422). |
| F4 | Catalogue public : recherche, filtres, pagination | Événements publiés seedés | 1) `/evenements` 2) rechercher 3) filtrer catégorie/date/statut/disponibilité 4) paginer | Liste publique sans auth, filtres combinables, pagination/meta JSON:API | **Vérifié par tests** : `EventApiTest` (filtres/pagination) + smoke `GET /api/v1/events` 200. |
| F5 | Fiche événement détaillée | Slug publié | 1) ouvrir `/evenements/{slug}` | Dates, lieu, capacité, places restantes, deadline, statut affichés | **Vérifié par tests** : `EventApiTest` (show public) + smoke API. |
| F6 | Inscription avec contrôle de capacité atomique | Participant connecté+vérifié, événement publié ouvert | 1) s'inscrire 2) retenter 3) tester événement complet | 201 première inscription, doublon refusé (409/422), complet refusé, capacité jamais dépassée | **Vérifié par tests** : `RegistrationApiTest` ; charge : 20 requêtes concurrentes => 1 succès / 19 conflits (Phase 12). |
| F7 | Annulation d'inscription (libère place) | Inscription confirmée | 1) annuler sa participation 2) vérifier compteur | Statut `cancelled`, place libérée, pas de suppression physique | **Vérifié par tests** : `RegistrationApiTest` (cancel, capacité). |
| F8 | Liste inscriptions + export CSV | Organisateur propriétaire / admin | 1) ouvrir participants 2) exporter CSV | Liste visible propriétaire/admin, export CSV téléchargé, colonnes correctes, injection CSV neutralisée | **Vérifié par tests** : `RegistrationApiTest` (index/export/forbidden). |
| F9 | Espace « Mes inscriptions » | Participant connecté | 1) `/mes-inscriptions` | Liste paginée, statut, lien événement, annulation possible | **Vérifié par tests** : `RegistrationApiTest` (mine). |
| F10 | Tableau de bord + indicateurs | Organisateur connecté | 1) `/tableau-de-bord` 2) `/mes-evenements` | Stats scoped utilisateur, taux de remplissage, liste événements (dont brouillons du propriétaire) | **Vérifié par tests** : `MeDashboardApiTest` (stats + mes events + scope/403). |
| F11 | Notifications e-mail (confirmation, annulation, rappel) | Mailpit actif, queue sync/worker | 1) s'inscrire 2) annuler 3) exécuter rappel | Mails FR confirmation/annulation reçus ; rappel J-1 envoyé aux inscrits confirmés | **Vérifié par tests** : `RegistrationMailTest`, `EventReminderTest`. |

### Captures d'écran (manuelles, à joindre lors de la démo)

À produire sur l'environnement local et déposer dans `docs/recette/captures/` :
- `F1-inscription.png`, `F1-connexion.png`, `F1-reset-mailpit.png`
- `F3-creation-evenement.png`, `F3-publication.png`
- `F4-catalogue-filtres.png`, `F5-detail-evenement.png`
- `F6-inscription-confirmee.png`, `F6-conflit-complet.png`
- `F8-participants-export-csv.png`, `F9-mes-inscriptions.png`, `F10-tableau-de-bord.png`
- `F11-mail-confirmation.png`, `F11-mail-annulation.png`

> Les captures ne sont pas générées automatiquement dans cet environnement (pas d'interaction GUI). Les scénarios sont couverts par tests automatisés et smoke API (preuves en section 4).

## 3. Présentation (résumé)

- **Architecture** : monorepo `backend/` (Laravel 13 API JSON:API) + `frontend/` (React 19/Vite SPA). Voir `docs/architecture.md`.
- **Sécurité** : Sanctum SPA + Fortify, Spatie roles/permissions, Policies owner/admin, validation Form Requests, rate limiting, en-têtes sécurité, logs masqués, audits deps, CI. Voir `docs/security.md` et ADR-002/003/006/007.
- **Limites connues / V2** : voir `README.md` section « Limitations connues ».

## 4. Preuves d'exécution (Phase 14)

- Tests backend Feature : `112 passed (537 assertions)` (suite complète exécutée, voir `docs/phase14-commands.md`).
- Smoke API : `GET /up` = 200, `GET /api/v1/events` = 200 JSON:API.
- Données démo : comptes/rôles/événements/statuts vérifiés par requêtes SQL (section 2 de `docs/phase14-commands.md`).

## 5. Remise des livrables

| Livrable | Emplacement |
|---|---|
| Dépôt Git | `https://github.com/ayoube-hssi/fullstack.git` (branche `hssi`) |
| Documentation | `README.md`, `docs/architecture.md`, `docs/database.md`, `docs/api.md`, `docs/openapi.yaml`, `docs/security.md`, `docs/deployment.md`, `docs/adr/` |
| Recette | `docs/recette.md`, `docs/phase14-commands.md`, captures à ajouter dans `docs/recette/captures/` |
| Accès recette local | Front `http://localhost:5173`, API `http://localhost:8000`, Mailpit `http://localhost:8025` |
| Credentials démo | voir §1 (à changer en production) |
