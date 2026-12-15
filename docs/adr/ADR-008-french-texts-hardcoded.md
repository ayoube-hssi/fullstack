# ADR-008 : Textes d'interface figés en français (pas d'i18n)

## Contexte

Le cahier des charges impose : **aucun système de traduction / i18n**, tous les textes visibles sont en français, écrits en dur mais centralisés.

## Décision

- **Aucune bibliothèque i18n** (`vue-i18n`, `react-i18next`, `laravel-lang` non utilisés)
- Libellés écrits **en dur dans le JSX**, mais centralisés dans `src/lib/textes.js` sous forme de constantes nommées :

```js
// src/lib/textes.js — textes figés en français (aucun système de traduction)
export const textes = {
  appNom: 'Gestion des événements',
  navEvenements: 'Événements',
  navMesInscriptions: 'Mes inscriptions',
  actionCreer: 'Créer un événement',
  actionInscrire: "S'inscrire",
  actionAnnuler: 'Annuler mon inscription',
  labelPlacesRestantes: 'Places disponibles',
  labelDateDebut: 'Date de début',
  labelLieu: 'Lieu',
  statutPublie: 'Publié',
  statutBrouillon: 'Brouillon',
  statutComplet: 'Complet',
  messageSuccesInscription: 'Votre inscription a été confirmée.',
  messageErreurCapacite: "Désolé, il n'y a plus de places disponibles.",
  messageErreurGenerique: "Une erreur est survenue. Veuillez réessayer.",
} as const;
```

- Messages d'erreur API et validation Laravel également en français (`lang/fr/` publié, `config/app.php` → `'locale' => 'fr'`)
- Le **code** (variables, classes, colonnes DB, routes) reste **en anglais** : seule la couche visible par l'utilisateur est en français.

## Conséquences

### Positives
- Zéro complexité i18n (pas de clés, pas de fichiers de traduction, pas de détection de locale)
- Un seul endroit à corriger en cas de faute (`src/lib/textes.js`)
- Bundle JS plus petit (pas de runtime i18n)
- Conforme à la contrainte produit explicite

### Négatives
- Impossible d'ajouter une langue plus tard sans refactor majeur
- Textes dupliqués si même libellé utilisé côté backend (messages validation) et frontend

## Alternatives écartées

- **i18n complet** : exclu par le cahier des charges ("Multilingue / i18n : **interdit** dans cette version").

---

*Décision validée le 28/11/2026 — Phase 0*