# ADR-007 : Contrôle de capacité avec verrou ligne (lockForUpdate)

## Contexte

La règle métier critique : **aucune inscription ne doit dépasser la capacité de l'événement, même sous concurrence** (plusieurs utilisateurs s'inscrivent simultanément sur le dernier créneau).

## Décision

**Transaction avec verrou pessimiste** (`lockForUpdate`) + **contrainte d'unicité** base de données :

```php
return DB::transaction(function () use ($event, $user) {
    $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

    // Vérifications métier sur l'événement verrouillé
    if ($locked->status !== EventStatus::Published) throw new EventNotOpenForRegistration();
    if ($locked->registration_deadline->isPast()) throw new RegistrationDeadlinePassed();

    // Doublon ? Réactivation si annulé, sinon erreur
    $existing = Registration::where('event_id', $locked->id)
        ->where('user_id', $user->id)->first();
    if ($existing && $existing->status === RegistrationStatus::Confirmed) {
        throw new AlreadyRegistered();
    }

    // Capacité : comptage atomique sur lignes verrouillées
    $confirmed = Registration::where('event_id', $locked->id)
        ->where('status', RegistrationStatus::Confirmed)->count();
    if ($confirmed >= $locked->capacity) throw new EventIsFull(); // 409

    // Création / réactivation + incrément reserved_count
    $registration = $existing
        ? tap($existing)->update(['status' => Confirmed, 'registered_at' => now(), 'cancelled_at' => null])
        : Registration::create([...]);
    $locked->increment('reserved_count');
    return $registration;
}, 3); // 3 tentatives en cas de deadlock
```

Contrainte `UNIQUE(event_id, user_id)` en base pour empêcher les doublons au niveau stockage.

## Conséquences

### Positives
- **Garantie forte** : impossible de dépasser la capacité, même avec 100 requêtes simultanées
- `reserved_count` dénormalisé tenu à jour dans la même transaction
- Réinscription supportée (réactivation d'une inscription annulée)
- Deadlock géré par retry (3 tentatives)

### Négatives
- Verrou sur la ligne `events` → contention possible sur événements très populaires
- Nécessite index sur `registrations(event_id, status)` pour le `COUNT` rapide

## Alternatives écartées

- **Comptage sans verrou** (`$event->registrations()->confirmed()->count()`) : **race condition** certaine, surréservation garantie sous charge.
- **Confiance dans le frontend** : inacceptable (contournable, pas de sécurité).
- **File d'attente / liste d'attente** : hors périmètre MVP (V2).

---

*Décision validée le 28/11/2026 — Phase 0*