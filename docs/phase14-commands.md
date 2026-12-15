# Phase 14 — Recette et livraison (commandes & preuves)

Date : 2026-12-15  
Environnement : Windows + Docker Compose (php/mysql/redis/mailpit/node).

## 1. État runtime

```powershell
docker compose ps --status running --format "table {{.Name}}\t{{.Status}}"
```

```text
NAME             STATUS
events-mailpit   Up 7 days (healthy)
events-mysql     Up 7 days (healthy)
events-node      Up 4 days
events-php       Up 26 hours
events-redis     Up 7 days
```

```powershell
docker compose exec -T -w /var/www php php artisan --version
```

```text
Laravel Framework 13.46.0
```

## 2. Jeu de démonstration (comptes / rôles / événements)

Vérification des comptes de démo et rôles :

```powershell
docker compose exec -T mysql mysql -uevents -psecret events -e "SELECT u.email,u.name,u.statut,r.name as role FROM users u JOIN model_has_roles mr ON mr.model_id=u.id AND mr.model_type='App\\Models\\User' JOIN roles r ON r.id=mr.role_id WHERE u.email IN ('admin@evenements.test','organisateur1@evenements.test','organisateur2@evenements.test','organisateur3@evenements.test') ORDER BY u.id;"
```

```text
email	name	statut	role
admin@evenements.test	Admin Événements	actif	admin
organisateur1@evenements.test	Camille Martin	actif	organisateur
organisateur2@evenements.test	Nicolas Bernard	actif	organisateur
organisateur3@evenements.test	Sophie Dubois	actif	organisateur
```

Participant de démo :

```powershell
docker compose exec -T mysql mysql -uevents -psecret events -e "SELECT u.email,u.name FROM users u JOIN model_has_roles mr ON mr.model_id=u.id AND mr.model_type='App\\Models\\User' JOIN roles r ON r.id=mr.role_id WHERE r.name='participant' AND u.email NOT LIKE '%@example.test%' ORDER BY u.id LIMIT 5;"
```

```text
email	name
virginie.cousin@example.net	Inès Roche
theophile43@example.com	Josette Pinto
tlegoff@example.org	Gérard Jacob
bmeunier@example.com	Élodie Dumont-Le Goff
valentin.marcel@example.net	Adèle-Suzanne Brunel
```

Répartition des événements par statut :

```powershell
docker compose exec -T mysql mysql -uevents -psecret events -e "SELECT status, COUNT(*) total FROM events GROUP BY status ORDER BY status; SELECT id,slug,title,status FROM events ORDER BY FIELD(status,'draft','published','cancelled','completed'), id;"
```

```text
status	total
draft	3
published	12
cancelled	3
completed	4
```

(Exemples : brouillons `exposition-photo-en-plein-air/tournoi-dechecs/atelier-jardinage-urbain`, publiés dont complets `concert-de-jazz-au-parc`…, annulés `concert-de-musique-electronique`…, terminés `gala-de-fin-dannee`…).

Comptes techniques smoke (à ne pas utiliser en démo publique) :

```text
phase9.1796759887064@example.test
smoke.reset.p9@example.test
smoke.unverified.p9@example.test
smoke.phase11.org@example.test
smoke.phase11.part@example.test
```

> Mot de passe démo (seed) : `password` (à changer en production).

## 3. Smoke API

```powershell
curl.exe -s -o NUL -w "up=%{http_code}" http://localhost:8000/up
curl.exe -s -o NUL -w "events=%{http_code}" http://localhost:8000/api/v1/events
```

```text
up=200
events=200
```

## 4. Tests automatisés (preuve recette F1–F11)

Suite Feature (couvre auth, vérification e-mail, CRUD/publish/cancel événements, catalogue/filtres, inscription/capacité/annulation, export CSV, mes inscriptions, dashboard, notifications/rappel) :

```powershell
docker compose exec -T -w /var/www php php artisan test --testsuite=Feature
```

```text
PASS  Tests\Feature\ExampleTest
PASS  Tests\Feature\SecurityHeadersTest
Tests:    84 passed (475 assertions)
Duration: 432.83s
```

Suite complète (exécutée deux fois le 2026-12-15) :

```powershell
docker compose exec -T -w /var/www php php artisan test
```

```text
# exécution 1
Tests:    112 passed (537 assertions)
Duration: 553.59s

# exécution 2
Tests:    112 passed (537 assertions)
```

## 5. Livrables / références

- Script de recette : `docs/recette.md`
- Docs : `README.md`, `docs/architecture.md`, `docs/security.md`, `docs/deployment.md`, `docs/api.md`, `docs/openapi.yaml`, `docs/adr/`
- Captures GUI : à placer dans `docs/recette/captures/` (non générées automatiquement).
