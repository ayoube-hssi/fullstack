# ADR-001 : Architecture Monorepo Laravel API + React SPA

## Contexte

Le projet nécessite une API Laravel 13 (backend) et une SPA React (frontend) qui communiquent via un contrat REST/JSON:API. Deux approches principales étaient envisageables :

1. **Monorepo** : `backend/` + `frontend/` dans un seul dépôt Git
2. **Dépôts séparés** : un repo pour l'API, un repo pour le SPA

## Décision

Architecture **monorepo** avec la structure suivante :
```
Full Stack/
├── backend/    # Laravel 13 API
├── frontend/   # React 19 + Vite SPA
├── docs/       # Documentation partagée
└── docker-compose.yml
```

## Conséquences

### Positives
- Déploiements indépendants possibles (chaque dossier a son Dockerfile)
- Partage facile de la documentation (`docs/`, `ROADMAP.md`, `CHANGELOG.md`)
- CI unique avec jobs parallèles backend/frontend
- Pas de problème de versionnage d'API entre dépôts
- Revues de code atomiques (backend + frontend dans la même PR)

### Négatives
- Clone plus lourd pour les contributeurs frontend-only
- Nécessite une CI bien configurée pour ne pas tout relancer à chaque changement

## Alternatives écartées

- **Laravel Breeze/Inertia/React** : fournit des pages Inertia rendues côté serveur, pas un contrat API REST autonome réutilisable par un client mobile futur.
- **Deux dépôts Git séparés** : complexifie la synchronisation des versions d'API, double la gestion des issues/PR, complique les revues croisées.

---

*Décision validée le 28/11/2026 — Phase 0*