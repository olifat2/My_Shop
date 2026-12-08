# Conception de la base de données

- **SGBD retenu :** PostgreSQL
- **État :** migrations Laravel initiales appliquées ; schéma métier du catalogue à concevoir

## État actuel

La base PostgreSQL `myshop_v2` a été créée pour le développement local. Les migrations Laravel initiales (utilisateurs, cache, jobs et jetons Sanctum) ont été exécutées avec succès.

## Référence documentaire

La conception conceptuelle du catalogue est décrite dans [`catalogue-technical-design.md`](../requirements/catalogue/catalogue-technical-design.md). Ce document définit les entités candidates et les règles métier, mais ne constitue pas encore un dictionnaire SQL final.

## Documents à créer lors de la prochaine étape

- `entity-relationship-diagram.md` : schéma relationnel détaillé et cardinalités.
- `data-dictionary.md` : champs, types, nullabilité, valeurs par défaut, index et contraintes.
- `migration-policy.md` : conventions et règles d'évolution des migrations.

## Principes

- PostgreSQL est la base de référence pour le développement et la production.
- Les migrations Laravel sont la source de vérité de la structure effectivement déployée.
- Les tables métier doivent garantir l'isolation par boutique.
- Les clés étrangères, contraintes d'unicité, index et règles de suppression seront définis avant les migrations.
- Ne pas introduire de colonnes de stock dans les tables du catalogue à ce stade.
