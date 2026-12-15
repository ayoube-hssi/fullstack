# ADR-005 : Sérialisation JSON:API native Laravel 13

## Contexte

L'API doit retourner des réponses normalisées, avec support des `includes` (relations), `fields` (champs partiels), pagination standardisée. Plusieurs options :

1. **Laravel JsonApiResource natif** (`php artisan make:resource --json-api`)
2. **Package tiers** (`cloudcreativity/laravel-json-api`, `spatie/laravel-fractal`)
3. **Resources maison** (`JsonResource` + enveloppe personnalisée)

## Décision

Utiliser **JsonApiResource natif de Laravel 13** :

```php
php artisan make:resource EventResource --json-api
php artisan make:resource RegistrationResource --json-api
php artisan make:resource UserResource --json-api
```

Configuration dans un Service Provider :
```php
JsonApiResource::maxRelationshipDepth(2);
JsonApiResource::defaultIncludes(['organizer', 'category']);
```

## Conséquences

### Positives
- Zéro package supplémentaire (inclus dans Laravel 13)
- Support natif `?include=organizer,category` et `?fields[events]=title,starts_at`
- Pagination JSON:API standard (`links`, `meta`)
- Types de retour IDE-friendly (casts Eloquent → attributs JSON:API)

### Négatives
- Moins flexible que Fractal pour des transformations très complexes
- Documentation officielle encore partielle sur les fonctionnalités avancées

## Alternatives écartées

- **cloudcreativity/laravel-json-api** : package complet mais ajoute une dépendance lourde ; le natif couvre 95% des besoins.
- **JsonResource maison** : réinvente l'enveloppe, les includes, la pagination, les erreurs → maintenance coûteuse.

---

*Décision validée le 28/11/2026 — Phase 0*