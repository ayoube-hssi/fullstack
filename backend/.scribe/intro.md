# Introduction

API REST JSON:API v1 pour la gestion des événements et des inscriptions. Les routes publiques exposent le catalogue; les routes protégées utilisent Sanctum (cookies SPA + CSRF ou jeton Bearer).

<aside>
    <strong>Base URL</strong>: <code>http://localhost:8000</code>
</aside>

Cette documentation est générée par Scribe à partir des routes Laravel. La référence fonctionnelle détaillée (règles métier, exemples JSON:API) reste dans `docs/api.md`.

- Préfixe : `/api/v1`
- Format : JSON:API (`application/vnd.api+json`)
- Authentification : Sanctum SPA (cookie de session + `X-XSRF-TOKEN`) ou jeton Bearer (`Authorization: Bearer <token>`)
- Erreurs : objet `errors[]` JSON:API en français

