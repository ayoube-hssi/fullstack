# Phase 7 - Journal des commandes exécutées

**Date :** 2026-12-07 (session de travail)  
**Branche :** `hssi`  
**Répertoire de travail :** `C:\Users\ayoub\Desktop\Bachelor Projects\Full Stack`  
**Shell :** PowerShell (Windows), commandes Laravel/Composer/Pint/PHPStan/PHPUnit exécutées dans le conteneur Docker `php`  
**Objectif (ROADMAP §8, Phase 7) :** rendre les effets de bord d'inscription asynchrones et fiables (événements/listeners/jobs mail, rappel J-1 planifié), préparer l'envoi via Resend, et valider par tests sans commit/push.

> Ce fichier liste les commandes exécutées pendant la Phase 7, avec leur description et le résultat observé. Aucun commit ni push n'a été effectué.

---

## 1. Commandes exécutées

### 1. Vérification de l'environnement / contexte

```powershell
docker compose exec -T -w /var/www php composer show --direct
Get-Content backend/config/mail.php
Get-Content backend/config/services.php
Get-Content backend/.env.example
```

**Description :** vérifie les dépendances, la configuration mail/queue existante et le support Resend déjà présent dans la config Laravel.  
**Résultat :** `QUEUE_CONNECTION=database`, mailer par défaut `log` en local, mailer `resend` disponible dans `config/mail.php` + `config/services.php` (clé `RESEND_API_KEY`), Mailpit présent dans `docker-compose.yml`.

### 2. Installation Resend

```bash
docker compose exec -T -w /var/www php composer require resend/resend-php --no-interaction
```

**Description :** ajoute le SDK Resend demandé pour l'envoi transactionnel.  
**Résultat :** `resend/resend-php v1.1.0` installé (`composer.json` / `composer.lock` mis à jour).

### 3. Génération des squelettes

```bash
docker compose exec -T -w /var/www php php artisan make:event RegistrationConfirmed
docker compose exec -T -w /var/www php php artisan make:event RegistrationCancelled
docker compose exec -T -w /var/www php php artisan make:listener QueueRegistrationConfirmedMail --event=RegistrationConfirmed
docker compose exec -T -w /var/www php php artisan make:listener QueueRegistrationCancelledMail --event=RegistrationCancelled
docker compose exec -T -w /var/www php php artisan make:job SendRegistrationMail
docker compose exec -T -w /var/www php php artisan make:notification RegistrationConfirmedNotification
docker compose exec -T -w /var/www php php artisan make:notification RegistrationCancelledNotification
docker compose exec -T -w /var/www php php artisan make:job SendEventReminder
```

**Description :** génère les événements, listeners, job mail, notifications et job de rappel.  
**Résultat :** fichiers créés puis implémentés.

### 4. Implémentation (résumé)

- `App\Events\RegistrationConfirmed` / `RegistrationCancelled` : événements domaine portant la `Registration`.
- `App\Listeners\QueueRegistrationConfirmedMail` / `QueueRegistrationCancelledMail` : dispatchent `SendRegistrationMail` (queue `mail`) ; enregistrés dans `AppServiceProvider`.
- `App\Jobs\SendRegistrationMail` : `ShouldQueue`, `afterCommit()`, `tries=3`, `backoff=[10,60,300]`, queue `mail` ; envoie la notification confirmation/annulation.
- `App\Notifications\RegistrationConfirmedNotification` / `RegistrationCancelledNotification` : mail en français (titre + date formatée `locale('fr')->isoFormat(...)` + lieu + lien).
- `App\Jobs\SendEventReminder` + `App\Console\Commands\SendEventRemindersCommand` (`events:send-reminders {--date=} {--sync}`) : rappelle J-1 les participants confirmés des événements publiés (ignore annulés/autres dates).
- `routes/console.php` : planifie `events:send-reminders` chaque jour à `09:00` avec `withoutOverlapping()` (conserve la réconciliation capacité).
- `RegisterParticipant` / `CancelRegistration` : émission des événements après transaction réussie (pas d'événement si échec/annulation no-op).
- Config Resend : `.env.example` documente `MAIL_MAILER=resend` + `RESEND_API_KEY` (et note Mailpit local) ; `.env` local reçoit `RESEND_API_KEY=` (valeur vide). `config/mail.php` / `config/services.php` déjà prêts.
- Templates FR publiés/personnalisés : `resources/views/vendor/notifications/email.blade.php`, `resources/views/vendor/mail/html/message.blade.php`.

### 5. Publication des templates mail/notifications (FR)

```bash
docker compose exec -T -w /var/www php php artisan vendor:publish --tag=laravel-notifications
docker compose exec -T -w /var/www php php artisan vendor:publish --tag=laravel-mail
```

**Description :** publie les templates par défaut pour les adapter en français.  
**Résultat :** templates copiés dans `resources/views/vendor/notifications` et `resources/views/vendor/mail`, puis personnalisés (salutations/libellés FR).

### 6. Tests Phase 7

```bash
docker compose exec -T -w /var/www php php artisan test --filter=RegistrationNotificationTest
```

**Description :** valide le dispatch des jobs (after commit), l'absence d'envoi en cas d'échec métier, le contenu FR des mails et le rappel J-1.  
**Résultat :** `PASS - 6 passed (19 assertions)`.

Cas couverts :
- inscription réussie => job confirmation dispatché (`mail`, `afterCommit`, tries=3) ;
- annulation => job annulation dispatché ;
- échec métier (événement complet) => aucun job/événement mail dispatché ;
- mail confirmation contient le titre et la date FR (`jeudi 10 décembre 2026 à 14h30`) ;
- mail annulation contient titre/date FR + motif ;
- rappel J-1 notifie uniquement les inscrits confirmés des événements publiés du lendemain.

### 7. Formatage / analyse statique

```bash
docker compose exec -T -w /var/www php ./vendor/bin/pint
docker compose exec -T -w /var/www php ./vendor/bin/phpstan analyse --memory-limit=512M
```

**Description :** formatage PSR-12/Laravel Pint + analyse statique Larastan.  
**Résultat :** Pint `PASS` (fichiers Phase 7 formatés). PHPStan `PASS` (`[OK] No errors`).

### 8. Validation planification / file d'attente

```bash
docker compose exec -T -w /var/www php php artisan schedule:list
docker compose exec -T -w /var/www php php artisan queue:failed
docker compose exec -T -w /var/www php php artisan events:send-reminders --sync --date=2026-05-07
```

**Description :** vérifie la présence des tâches planifiées, l'état des jobs échoués et l'exécution manuelle du rappel.  
**Résultat observé :**
- `schedule:list` contient `events:reconcile-capacity` (03:10) et `events:send-reminders` (09:00) ;
- `queue:failed` => `No failed jobs found.` ;
- `events:send-reminders --sync --date=2026-05-07` => `Rappels événements envoyés (mode synchrone).`

### 9. Vérification Resend (configuration) + smoke rendu

```bash
docker compose exec -T -w /var/www php php artisan tinker --execute="dump(config('mail.mailers.resend')); dump(config('services.resend')); dump(config('mail.default'));"
docker compose exec -T -w /var/www php php _smoke.php
```

**Description :** confirme que le transport Resend est câblé et qu'un rendu de notification contient les données attendues.  
**Résultat observé :**
- config `resend.transport=resend`, `services.resend.key` lu depuis env, `mail.default=log` (local) ;
- smoke rendu notification : `Inscription confirmée : Smoke Test` + `contains_title=yes`.

> Note : aucun envoi réel via l'API Resend n'a été effectué (pas de clé/expéditeur vérifié dans cet environnement). L'intégration est prête côté code/config ; le passage en envoi réel se fait avec `MAIL_MAILER=resend` + `RESEND_API_KEY` valide.

### 10. Régression complète

```bash
docker compose exec -T -w /var/www php php artisan test
```

**Description :** exécute toute la suite backend après les changements Phase 7.  
**Résultat :** `PASS - 105 passed (481 assertions)`.

## 2. Vérifications complémentaires (hors commande artisan)

- Les jobs mail utilisent `afterCommit()` et sont dispatchés après la transaction métier => aucun mail programmé si la transaction d'inscription échoue (testé).
- `SendRegistrationMail` / `SendEventReminder` : `tries=3`, backoff `[10, 60, 300]` ; queue `mail`.
- Les erreurs d'envoi sont observables via `failed_jobs` / `php artisan queue:failed` (table présente, aucun échec observé).
- Aucune action git de publication (`git commit`, `git push`) n'a été réalisée.

## 3. Résultat Phase 7

- Notifications inscription/annulation asynchrones et fiables : **OK**.
- Rappel J-1 planifié (`09:00`, `withoutOverlapping`) : **OK**.
- Mailpit local / Resend prêt en configuration : **OK**.
- Templates mail FR : **OK**.
- Tests + Pint + PHPStan + suite complète : **OK**.
- Fichiers modifiés/créés : non commités (validation locale uniquement).
