# ADR-009 : Stack de tests — Pest (backend), Vitest + Playwright (frontend)

## Contexte

Choix des outils de test pour garantir la qualité sur le long terme.

## Décision

| Couche | Outils | Justification |
|--------|--------|---------------|
| **Backend (PHP)** | **Pest** + PHPUnit | Syntaxe expressive, parallélisme natif, watch mode, plugins Laravel ; exécuté sur SQLite en mémoire pour l'isolation |
| **Frontend (JS)** | **Vitest** + **Testing Library** | Rapide (Vite natif), API compatible Jest, Testing Library pour composants React |
| **E2E** | **Playwright** (Chromium/Firefox/WebKit, headless) | Multi-navigateurs, auto-wait, trace viewer, fixtures, parallélisme |

Configuration CI : `php artisan test --parallel`, `npm run test`, `npx playwright test`.

## Conséquences

### Positives
- Écosystème cohérent et moderne (pas de PHPUnit verbeux, pas de Jest lent)
- Pest = DX excellente (--filter, --compact, datasets, architecture tests)
- Playwright = standard de facto E2E, support mobile, traces visuelles
- Couverture backend + frontend + E2E dans la même CI

### Négatives
- Pest nécessite apprentissage (mais syntaxe proche de PHPUnit)
- Playwright plus lourd que Cypress (installation navigateurs)
- Vitest + Testing Library = 2 outils au lieu d'un seul (Jest + RTL)

## Alternatives écartées

- **PHPUnit pur** : verbose, pas de watch mode natif, moins expressif.
- **Jest** : plus lent (pas de Vite natif), configuration complexe avec ESM.
- **Cypress** : mono-navigateur (Chromium), pas de parallélisme natif gratuit, architecture différente.

---

*Décision validée le 28/11/2026 — Phase 0*