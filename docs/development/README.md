# Règles de développement MyShop 2.0

## Branches

- `main` : version stable de référence (MyShop 1.0.0 pour le moment).
- `develop-v2` : intégration de la nouvelle implémentation.
- Branches de travail : une branche par fonctionnalité ou changement documentaire, créée depuis `develop-v2`.

Exemples : `feature/catalogue-domain-model`, `docs/catalogue-foundation`, `fix/product-validation`.

## Commits

Préférer des messages explicites, par exemple :

- `docs: add catalogue technical design`
- `feat: add store category templates`
- `test: cover product variant validation`
- `fix: enforce store ownership on products`

## Pull Requests

Une branche de travail est intégrée à `develop-v2` par Pull Request après revue et vérifications pertinentes. Ne pas développer directement sur `main`.

## Configuration locale

- PHP et Composer requis pour Laravel.
- Node.js et npm requis pour les ressources frontend.
- PostgreSQL est la base principale.
- Le fichier `.env` est local et ne doit jamais être ajouté au dépôt.

## Tests

Les migrations, tests et vérifications doivent être exécutés dans un environnement PostgreSQL représentatif. Les tests utilisant SQLite seul ne suffisent pas à valider les comportements PostgreSQL spécifiques.

## Documentation

Toute évolution du modèle métier doit mettre à jour les exigences et, si nécessaire, les ADR. Les documents marqués « Proposé » ne doivent pas être présentés comme des fonctionnalités livrées.
