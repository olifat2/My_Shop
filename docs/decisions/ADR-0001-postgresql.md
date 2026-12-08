# ADR-0001 — PostgreSQL comme base de données principale

- **Statut :** Acceptée
- **Date :** 2026-12-08

## Contexte

MyShop 2.0 doit gérer des boutiques, plusieurs utilisateurs, un catalogue structuré, des relations métier et, ultérieurement, des opérations de stock concurrentes. SQLite était utilisé dans la première version.

## Décision

PostgreSQL est retenu comme SGBD principal de MyShop 2.0. Le développement local utilise PostgreSQL 18. Le pilote PHP `pdo_pgsql` est requis.

## Conséquences

- Les migrations et tests d'intégration doivent être compatibles PostgreSQL.
- Les fonctionnalités spécifiques de PostgreSQL doivent être employées avec discernement afin de préserver la maintenabilité Laravel.
- Les identifiants et mots de passe restent dans les variables d'environnement et ne sont jamais versionnés.
