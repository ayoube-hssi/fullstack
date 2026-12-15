# ADR-002 : Authentification Sanctum SPA (Cookies + CSRF)

## Contexte

Laravel 13 déconseille d'utiliser des tokens personnels (Bearer tokens) pour authentifier son propre SPA first-party. La recommandation officielle est d'utiliser **Sanctum avec cookies de session + protection CSRF** pour le SPA, et de réserver les tokens personnels aux clients tiers (mobile, intégrateurs).

## Décision

Configuration Sanctum **stateful** pour le SPA :

- `FRONTEND_URL=https://app.exemple.test`
- `APP_URL=https://api.exemple.test` (même domaine de premier niveau)
- `config/sanctum.php` → `'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', 'app.exemple.test,localhost,127.0.0.1'))`
- `bootstrap/app.php` → `$middleware->statefulApi();`
- Le SPA appelle `GET /sanctum/csrf-cookie` avant toute requête `POST/PUT/PATCH/DELETE`
- Envoi automatique : `Accept: application/json`, `X-Requested-With: XMLHttpRequest`, `X-XSRF-TOKEN` (géré par Axios `withCredentials: true`)

En local : `localhost:5173` (SPA) et `localhost:8000` (API) partagent le domaine `localhost` → le cookie fonctionne sans configuration supplémentaire.

Les tokens Sanctum (`createToken()`) restent disponibles **uniquement** pour une future application mobile ou un intégrateur externe, avec des *abilities* (`events:read`, `registrations:write`) et expiration courte.

## Conséquences

### Positives
- Protection CSRF native (double soumission de cookie + header)
- Pas de token en `localStorage` → pas de vol par XSS
- Session HTTP-only, secure, sameSite=lax
- Conforme aux recommandations Laravel 13

### Négatives
- Nécessite même domaine de premier niveau (ou sous-domaines configurés)
- Plus complexe à débugger que Bearer token (cookies HttpOnly invisibles en JS)
- CORS doit être configuré précisément (`supports_credentials: true`)

## Alternatives écartées

- **Bearer token en localStorage** : vulnérable au XSS, réservé aux clients tiers.
- **Sanctum token en cookie sans CSRF** : moins sécurisé, non recommandé.

---

*Décision validée le 28/11/2026 — Phase 0*