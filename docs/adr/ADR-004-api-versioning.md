# ADR-004 : Versionning d'API par préfixe d'URL

## Contexte

L'API doit pouvoir évoluer sans casser les clients existants. Deux stratégies principales existent pour le versionning :

1. **Préfixe d'URL** : `/api/v1/...`, `/api/v2/...`
2. **Header `Accept`** : `application/vnd.api+json;version=1`

## Décision

**Versionning par préfixe d'URL** : `routes/api/v1.php` monté avec `apiPrefix: 'api/v1'` dans `bootstrap/app.php`.

## Conséquences

### Positives
- Simple, explicite, visible dans les logs et outils de debug
- Facile à router dans Nginx / load balancer
- Pas de négociation de contenu complexe
- Compatible avec tous les clients HTTP (même sans header `Accept` personnalisé)

### Négatives
- URLs plus longues
- Nécessite de dupliquer ou d'hériter les contrôleurs pour v2

## Alternatives écartées

- **Header `Accept` versionné** : plus "REST pur" mais complexe à débugger (curl, navigateur), nécessite middleware de négociation, moins visible dans les logs d'accès.

---

*Décision validée le 28/11/2026 — Phase 0*