# Conception de la base de données

- **SGBD retenu :** PostgreSQL
- **État :** migrations Laravel initiales appliquées ; schéma métier du catalogue en cours de conception

## État actuel de la base

La base PostgreSQL `myshop_v2` a été créée pour le développement local. Les migrations Laravel initiales (utilisateurs, cache, jobs et jetons Sanctum) ont été exécutées avec succès.

Les tables métier décrites dans les documents de conception ci-dessous ne sont pas encore considérées comme implémentées. Les migrations Laravel seront la source de vérité une fois créées et exécutées.

## Documents de conception

- [Référentiel des domaines et catégories](01-reference-domain-schema.md) : spécification détaillée de la première tranche de trois tables (`business_domains`, `business_domain_versions`, `category_templates`).
- [Conception technique du catalogue](../requirements/catalogue/catalogue-technical-design.md) : modèle conceptuel complet, y compris les futures tables des boutiques et du catalogue produit.
- [Configuration du domaine capillaire](../requirements/catalogue/domains/haircare.md) : catégories et caractéristiques métier prévues pour le premier domaine.

## Progression prévue

1. **Référentiel du domaine :** `business_domains`, `business_domain_versions`, `category_templates`.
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
