# Phase 9 - Journal des commandes executees

**Date :** 2026-12-08  
**Branche :** `hssi`  
**Repertoire de travail :** `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack`  
**Shell :** PowerShell (Windows), commandes frontend executees dans le conteneur Docker `node`  
**Objectif (ROADMAP, Phase 9) :** parcours d'authentification complet (inscription/connexion/mot de passe oublie/reset/verification/profil), guards et gestion 401.

> Aucun commit ni push n'a ete effectue.
> Rappel (a faire a chaque phase) : mettre a jour `CHANGELOG.md` et ajouter `docs/phaseN-commands.md`.

## 1. Verification contexte

```bash
docker compose ps --status running
docker compose exec -T -w /var/www php php artisan route:list --path=api/v1
```

**Resultat :** conteneurs actifs ; routes Fortify/API confirmees (`/api/v1/login`, `/register`, `/forgot-password`, `/reset-password`, `/email/verification-notification`, `/me`, `/user/profile-information`, `/user/password`).

## 2. Implementation (resume)

- `frontend/src/lib/api/auth.js` : `register/login/logout/forgotPassword/resetPassword/me/updateProfile/updatePassword/resendVerification` (CSRF avant mutations).
- `frontend/src/lib/api/authHooks.js` : hooks TanStack Query (`useMe/useLogin/useRegister/useLogout/useForgotPassword/useResetPassword/useResendVerification/useUpdateProfile/useUpdatePassword`) + invalidation cache.
- `frontend/src/lib/validators/authSchemas.js` : schemas Zod (messages FR) pour login/register/forgot/reset/profil/mot de passe.
- Guards : `RequireAuth`, `RequireGuest`, `RequireRole` (skeleton pendant verification session, redirection propre).
- Pages FR : `LoginPage`, `RegisterPage`, `ForgotPasswordPage`, `ResetPasswordPage`, `VerifyEmailPage`, `ProfilePage` (react-hook-form + zod, affichage erreurs champ/globales).
- `LayoutPublic` : affiche etat connecte (profil + deconnexion) ; `router.jsx` : routes auth/profile/verification + guards.
- `client.js` : mapping erreurs API + gestion 401 (message session expiree / redirection connexion hors pages auth).

## 3. Validation frontend

```bash
docker compose exec -T -w /app node npm run lint
docker compose exec -T -w /app node npm run build
```

**Resultat :**
- Lint : `PASS` (`eslint .`).
- Build : `PASS` (`vite build`, `1922 modules transformed`, `built`).

## 4. Smoke test auth runtime (preuve E2E session Sanctum)

Commande (conteneur node, fetch + cookie jar, Origin `http://localhost:5173`) :
- scenario : `/api/v1/me` (unauth, 401) -> CSRF -> login valide -> `/api/v1/me` (200 + roles) -> `/api/v1/me/registrations` (route protegee, 200) -> logout -> `/api/v1/me` (401).

Resultat observe (extrait) :
- `A) GET /api/v1/me` non authentifie => `401` + `{"errors":[{"status":"401","title":"Authentification requise.","detail":"Authentification requise."}]}`
- `B) GET /sanctum/csrf-cookie` => `204`, `xsrf_cookie_present= true`
- `C) POST /api/v1/login` (admin seed) => `200` + `{"two_factor":false}`
- `D) GET /api/v1/me` authentifie => `200` + `{"id":"1","email":"admin@evenements.test","roles":["admin"],"email_verified_at":"2026-12-04T20:29:19+00:00"}`
- `E) GET /api/v1/me/registrations` (protegee, session active) => `200` + `protected_route_ok= true`
- `G) POST /api/v1/logout` => `204`
- `H) GET /api/v1/me` apres logout => `401` + `logout_session_cleared= true`

Conclusion smoke : login/session OK, acces route protegee authentifie OK, logout invalide la session (requete suivante = 401).

## 5. Preuve comportement guard/401 cote frontend (code)

- `frontend/src/components/auth/RequireAuth.jsx` : `useMe()` -> skeleton pendant chargement -> `<Navigate to="/connexion" state={{ from: location }} />` si pas de session (pas de flash contenu protege).
- `frontend/src/lib/api/client.js` : intercepteur 401 (hors pages auth) stocke `sessionStorage['auth:message']=textes.erreurs.sessionExpiree` puis redirige vers `/connexion`.
- `frontend/src/pages/LoginPage.jsx` : lit `sessionStorage['auth:message']` et l'affiche (message FR session expiree).
- `frontend/src/lib/api/authHooks.js` : logout fait `setQueryData(['auth','me'], null)` puis `invalidateQueries` (cache/session client nettoyes).

## 6. Tests backend auth (preuve complementaire)

```bash
docker compose exec -T -w /var/www php php artisan test tests/Feature/Auth/RegistrationAndVerificationTest.php tests/Feature/Auth/LoginAndThrottleTest.php tests/Feature/Auth/PasswordResetTest.php
```

**Resultat :** `PASS 12 passed (61 assertions)` (inscription + verification email, login/me, logout, 401 sur `/me` sans auth, reset password, throttles).

## 7. Resultat Phase 9

- Auth SPA (login/register/forgot/reset/verification/profil) : **implemente (frontend)**.
- Guards + skeleton session + gestion 401 : **OK (preuve code + smoke runtime 401/redirect/logout)**.
- Validation Zod/RHF FR + erreurs API mappees : **OK**.
- Login/session/me + route protegee + logout session cleared : **OK (smoke runtime)**.
- Lint/build : **OK**.
- Aucun commit / aucun push.

## 8. Correctif 401 SPA + smoke navigateur automatise (preuve finale)

- Correctif `frontend/src/lib/api/client.js` : sur 401 d'une action protegee (hors `/api/v1/me` probe, hors login/2FA, hors pages auth), stocke `sessionStorage['auth:message']=textes.erreurs.sessionExpiree` puis hard-redirect vers `/connexion` (nettoyage etat memoire TanStack, message FR affiche). Les 401 `/api/v1/me` restent geres par les guards (pas de boucle).
- Correctif guards/messages : `RequireAuth` redirige vers `/connexion` avec `textes.auth.connexionRequise` ; `RequireRole` non-authentifie redirige vers `/connexion` (meme message), role refuse redirige vers `/`.
- Route de preuve role ajoutee : `/admin/acces` (protegee `RequireRole role="admin"`, placeholder FR) pour smoke automatisable du guard role.

Smoke navigateur automatise (Playwright + Edge headless, SPA `http://localhost:5173`, API `http://localhost:8000`, comptes seed admin/participant) :

```text
STEP1_UNAUTH_PROFIL_REDIRECT
  pathDuring=/profil
  finalPath=/connexion
  sawSkeleton=true
  meHits=1
  showsConnexionRequiseMessage=true
  showsWrongVerificationMessage=false

STEP2_LOGIN_SANITY
  path=/profil
  hasMonProfil=true
  hasUser=true
  hasLogout=true

STEP3_401_ACTION_REDIRECTS (action protegee profile update forcee en 401 + /me 401)
  path=/connexion
  showsSessionExpiredMessage=true
  hasLogoutButton=false
  hasConnexionLink=true

STEP3B_PROFIL_GUARDED_AFTER_401
  path=/connexion
  showsConnexionPage=true
  hasLogoutButton=false

STEP4_ROLE_UNAUTH_REDIRECTS_TO_CONNEXION
  attemptedPath=/admin/acces
  finalPath=/connexion
  showsConnexionRequiseMessage=true

STEP5_ROLE_PARTICIPANT_DENIED
  participantLoggedInOnProfil=true
  attemptedPath=/admin/acces
  finalPath=/
  redirectedAwayFromAdmin=true

STEP6_ROLE_ADMIN_ALLOWED
  finalPath=/admin/acces
  showsAdminZone=true
  showsReserved=true

STEP7_LOGOUT_CLEARS_SESSION
  afterLogoutPath=/connexion
  afterLogoutHasConnexion=true
  afterLogoutHasDeconnexion=false
  profilAfterLogoutPath=/connexion
  profilAfterLogoutShowsLogin=true

SUMMARY all true, RESULT=PASS
```

Validation frontend apres correctifs :
- `docker compose exec -T -w /app node npm run lint` => PASS
- `docker compose exec -T -w /app node npm run build` => PASS (vite build)

## 9. Limites restantes (constatees)

- Smoke navigateur automatise couvre : redirect unauth + skeleton/message FR, login -> profil, 401 action protegee -> redirect `/connexion` + message session expiree + UI auth nettoyee, guard `/profil` apres 401/logout, guard role (non-auth/participant refuse/admin autorise), logout.
- Pas de smoke SPA automatise pour les flux mot de passe oublie/reset/verification email (parcours implementes + tests backend auth passent).

## 10. Mise a jour smoke (2026-12-11, suite)

### Correctifs appliques pendant le smoke

- `backend/routes/web.php` : ajout de la route nommee `password.reset` (redirection vers le frontend `/reinitialiser-mot-de-passe?token=...&email=...`).
  - Cause: `POST /api/v1/forgot-password` retournait 500 (`Route [password.reset] not defined`) car la notification Fortify genere l'URL de reset.
- `frontend/src/lib/api/auth.js` : methodes auth completees (`forgotPassword`, `resetPassword`, `resendVerification`, `updateProfile`, `updatePassword`) avec appel CSRF explicite avant mutations.
- `frontend/src/lib/api/client.js` : conservation du handling 401 (refresh/probe `/api/v1/me` une fois via `_skipAuth401Handling`, puis redirect `/connexion` + message FR `sessionExpiree`) sans intercepteur CSRF request-side bloquant; message session-expiree pose avant redirect dur.
- `frontend/src/pages/LoginPage.jsx` : lecture synchrone initiale de `sessionStorage['auth:message']` pour afficher le message apres redirect dur.
- `frontend/src/pages/VerifyEmailPage.jsx` : affichage explicite de l'etat verifie/non verifie.

### Commandes

```powershell
docker compose exec -T -w /app node npm run lint
docker compose exec -T -w /app node npm run build
```

Resultat: PASS (build OK, warning chunk size uniquement).

### Smoke navigateur Playwright (Edge headless, SPA `http://localhost:5173`, API `http://localhost:8000`)

Preuve API/SPA (flux reels) :
- Forgot password (`/mot-de-passe-oublie`, email existant) : `GET /sanctum/csrf-cookie` 204, `POST /api/v1/forgot-password` 200, message FR affiche `Si un compte correspond a cette adresse, un lien de reinitialisation a ete envoye.`
- Reset password (`/reinitialiser-mot-de-passe?token=...&email=...`, token reel broker) : formulaire rendu, `POST /api/v1/reset-password` 200, redirection `/connexion` + message FR de reinitialisation affiche.
- Login apres reset : connexion avec le nouveau mot de passe => `/profil` (`Mon profil`, email utilisateur, statut verifie).
- Verification email (utilisateur non verifie connecte, `/verification-email`) : page rendue, bouton renvoi actif, `POST /api/v1/email/verification-notification` 202, message FR `Un nouveau lien de verification a ete envoye.` affiche.
- Verification email (utilisateur verifie) : page rendue, etat verifie affiche (`Votre adresse e-mail a ete verifiee.`), bouton renvoi desactive.

Regression 401 (action protegee) :
- Profil connecte, mutation profil forcee en 401 puis probe `/api/v1/me` forcee en 401 => redirection dure `/connexion` avec message FR `Votre session a expire. Veuillez vous reconnecter.` (PASS).

Note smoke:
- Les scripts Playwright combines ont eu des faux negatifs ponctuels lies aux donnees de test (token reset deja consomme / rate-limit forgot-password declenche apres repetitions). Les flux ci-dessus ont ete valides avec reponses API reelles et captures d'etat UI.

## 11. Smoke navigateur clean PASS (2026-12-11, run unique)

Contexte du run :
- Vite redemarre sur `:5173` (conteneur `events-node`) pour servir le frontend courant.
- Rate-limit `forgot-password` nettoye pour les emails de test.
- Token reset neuf genere (broker Laravel) pour `smoke.reset.p9@example.test`.
- Script Playwright (Edge headless, `http://localhost:5173`, API `http://localhost:8000`) execute en un seul run avec etats propres.

Commande (script temporaire) :

```powershell
# $env:TEMP\p9-playwright\smoke_p9_clean2.mjs (Edge headless, context FR)
node .\smoke_p9_clean2.mjs
```

Resultat (extrait) :

```text
=== STEP1_FORGOT_PASSWORD ===
{
  "path": "/mot-de-passe-oublie",
  "sawFormTitle": true,
  "sawSubmitButton": true,
  "showsSuccessMessage": true,
  "noRawError": true,
  "apiCalls": [
    { "m": "GET", "u": "/sanctum/csrf-cookie", "s": 204 },
    { "m": "POST", "u": "/api/v1/forgot-password", "s": 200 }
  ]
}

=== STEP2_RESET_PASSWORD ===
{
  "sawFormTitle": true,
  "redirectedToConnexion": true,
  "showsResetSuccessMessage": true,
  "apiCalls": [
    { "m": "GET", "u": "/sanctum/csrf-cookie", "s": 204 },
    { "m": "POST", "u": "/api/v1/reset-password", "s": 200 }
  ]
}

=== STEP3_LOGIN_AFTER_RESET ===
{
  "path": "/profil",
  "hasMonProfil": true,
  "showsUserEmail": true,
  "emailInputValue": "smoke.reset.p9@example.test",
  "showsVerifiedStatus": true
}

=== STEP4_VERIFICATION_PAGE_VERIFIED_USER ===
{
  "path": "/verification-email",
  "showsTitle": true,
  "showsAlreadyVerified": true,
  "resendDisabled": true,
  "showsEmail": true
}

=== STEP5_VERIFICATION_PAGE_UNVERIFIED_USER ===
{
  "profileShowsNonVerifie": true,
  "path": "/verification-email",
  "showsTitle": true,
  "showsEmail": true,
  "resendWorked": true,
  "apiCalls": [
    { "m": "GET", "u": "/sanctum/csrf-cookie", "s": 204 },
    { "m": "POST", "u": "/api/v1/email/verification-notification", "s": 202 }
  ]
}

=== STEP6_401_REGRESSION_AFTER_REFRESH_ATTEMPT ===
{
  "path": "/connexion",
  "showsSessionExpiredMessage": true,
  "hasLogoutButton": false
}

=== SUMMARY ===
{
  "forgotPassword_success": true,
  "resetPassword_redirectSuccess": true,
  "loginAfterReset_works": true,
  "verificationPage_verifiedState": true,
  "verificationPage_unverifiedResendWorks": true,
  "regression_401RedirectsWithSessionExpired": true
}

RESULT=PASS
```

Note: l'etape 4 (verification, utilisateur verifie) a ete verifiee dans la meme session SPA authentifiee (navigation SPA) pour valider l'etat UI "deja verifie" + bouton renvoi desactive. L'etape 6 confirme le comportement 401 action protegee : tentative de refresh session (probe `/api/v1/me`) puis redirection dure vers `/connexion` avec message FR session expiree.
