# ADR-006 : RBAC avec Spatie Laravel Permission + Policies Laravel

## Contexte

Le système nécessite trois rôles principaux (`admin`, `organisateur`, `participant`) avec des permissions fines. L'autorisation doit se faire au niveau ressource (Policies) avec refus par défaut.

## Décision

**Spatie Laravel Permission** pour la gestion des rôles/permissions + **Policies Laravel** pour l'autorisation par ressource.

- Rôles : `admin`, `organisateur`, `participant`
- Permissions fines : `events.create`, `events.update`, `events.publish`, `events.delete`, `registrations.read`, `registrations.manage`, `users.manage`
- Policies : `EventPolicy`, `RegistrationPolicy`, `UserPolicy` enregistrées dans `AuthServiceProvider`
- Refus par défaut : `$policies` avec `denyByDefault` (Laravel 13)
- Un **admin ne contourne pas une Policy** : il a des droits explicites via Spatie permissions

## Conséquences

### Positives
- Séparation claire : rôles/permissions (Spatie) = "qui peut quoi globalement" ; Policies = "peut-il sur cette ressource précise"
- Package Spatie mature, largement utilisé, compatible Laravel 13
- Policies testables isolément, réutilisables dans les contrôleurs et les gates Blade/React
- `Gate::authorize()` / `$this->authorize()` fonctionnent nativement

### Négatives
- Deux systèmes à comprendre (Spatie + Policies Laravel)
- Synchronisation manuelle des permissions lors des changements de rôle

## Alternatives écartées

- **Colonne `role` sur `users` + conditions dispersées** : ne scale pas, duplication de logique, difficile à tester, pas de permissions fines.
- **Spatie seul sans Policies** : authorization globale seulement, pas de vérification par instance (ex: "organisateur peut modifier SON événement seulement").

---

*Décision validée le 28/11/2026 — Phase 0*