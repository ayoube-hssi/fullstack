# ADR-003 : Fortify pour l'authentification headless

## Contexte

L'authentification (inscription, connexion, réinitialisation mot de passe, vérification e-mail, profil, 2FA) est un domaine complexe et sensible. La réinventer manuellement introduit des risques de sécurité et du code boilerplate important.

## Décision

Utiliser **Laravel Fortify** (`laravel/fortify`) pour exposer les endpoints headless sous `/api/v1` :

- `config/fortify.php` → `'prefix' => 'api/v1'`
- Fonctionnalités activées : `registration`, `resetPasswords`, `emailVerification`, `updateProfileInformation`, `updatePassword`, `twoFactorAuthentication`
- Personnalisation `app/Actions/Fortify/CreateNewUser.php` : politique de mot de passe forte (`Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()`), rôle `participant` par défaut
- Redirections Fortify vers `FRONTEND_URL` pour les flux non-JSON (e-mail de vérification, reset password)

## Conséquences

### Positives
- Package officiel Laravel, maintenu par l'équipe core
- Endpoints JSON natifs (pas de vues Blade)
- Sécurité éprouvée (throttling, 2FA, vérification e-mail)
- Évite ~500 lignes de contrôleurs/auth/actions manuels

### Négatives
- Configuration via tableau PHP (`config/fortify.php`) moins expressive que du code
- Personnalisation avancée nécessite de surcharger des Actions Fortify
- Couplage à la structure interne de Fortify (breaking changes possibles entre versions majeures)

## Alternatives écartées

- **Écriture manuelle des contrôleurs d'auth** : ~500 lignes, réinvente la roue, risque d'oubli sécurité (throttle, 2FA, email verification).
- **Laravel Breeze `api` stack** : maintenu mais non recommandé officiellement pour Laravel 13+ ; Fortify est la voie pérenne.

---

*Décision validée le 28/11/2026 — Phase 0*