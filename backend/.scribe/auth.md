# Authenticating requests

To authenticate requests, include an **`Authorization`** header with the value **`"Bearer {TOKEN}"`**.

All authenticated endpoints are marked with a `requires authentication` badge in the documentation below.

Authentification Sanctum : cookie de session SPA (après <code>GET /sanctum/csrf-cookie</code> puis login Fortify) ou jeton personnel Bearer. Les routes marquées "requires authentication" exigent un utilisateur connecté ; certaines exigent aussi un e-mail vérifié, un rôle ou la 2FA (admin).
