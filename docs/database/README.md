# Conception de la base de données

- **SGBD retenu :** PostgreSQL
- **État :** documentation validée ; première tranche métier préparée dans le code, exécution locale à confirmer

## État actuel de la base

La base PostgreSQL `myshop_v2` existe pour le développement local. Les migrations Laravel initiales (utilisateurs, cache, jobs et jetons Sanctum) sont conservées.

La première tranche métier ajoute trois migrations :

1. `business_domains`
2. `business_domain_versions`
3. `category_templates`

La présence des migrations et des modèles dans le code ne signifie pas que ces migrations ont déjà été exécutées sur la base locale. Les migrations Laravel restent la source de vérité du schéma effectivement déployé.

## Documents de conception

- [Référentiel des domaines et catégories](01-reference-domain-schema.md) : spécification détaillée des trois premières tables.
- [Conception technique du catalogue](../requirements/catalogue/catalogue-technical-design.md) : modèle conceptuel complet, y compris les futures tables des boutiques et du catalogue produit.
- [Configuration du domaine capillaire](../requirements/catalogue/domains/haircare.md) : catégories et caractéristiques métier prévues pour le premier domaine.

## Progression prévue

1. **Référentiel du domaine :** `business_domains`, `business_domain_versions`, `category_templates` — première tranche de code préparée.
2. **Référentiel des caractéristiques :** `attribute_templates`, `category_attribute_templates`.
3. **Espace boutique :** `stores`, `store_users`, `store_categories`.
4. **Catalogue produit :** produits, variantes, valeurs d'attributs, compositions et images.

Les étapes 2 à 4 seront détaillées dans leurs documents respectifs avant leur implémentation. Cette liste est un ordre de travail, pas une déclaration d'existence des tables.

## Principes

- PostgreSQL est la base de référence pour le développement et la production.
- Les migrations Laravel sont la source de vérité de la structure effectivement déployée.
- Les tables métier doivent garantir l'isolation par boutique.
- Les clés étrangères, contraintes d'unicité, index et règles de suppression sont définis avant les migrations correspondantes.
- Les versions publiées des configurations métier sont immuables ; une évolution passe par une nouvelle version.
- Ne pas introduire de colonnes de stock dans les tables du catalogue à ce stade.
- Ne pas utiliser `migrate:fresh` sur la base de développement existante : les nouvelles tables doivent être ajoutées par des migrations additives.
