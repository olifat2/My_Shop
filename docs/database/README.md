# Conception de la base de données

- **Projet :** MyShop 2.0
- **SGBD retenu :** PostgreSQL
- **Principe :** les migrations Laravel constituent la source de vérité de la structure réellement déployée.

## État des tranches métier

### Tranche 1 — Domaines et catégories modèles

Tables : `business_domains`, `business_domain_versions`, `category_templates`.

Implémentée, commitée et validée localement avec les tests PostgreSQL.

Document : [01-reference-domain-schema.md](01-reference-domain-schema.md).

### Tranche 2 — Caractéristiques modèles

Tables : `attribute_templates`, `category_attribute_templates`.

Implémentée, commitée et validée localement avec les tests PostgreSQL. La configuration initiale comporte 15 définitions, 87 associations et 16 catégories finales.

Document : [02-attribute-schema.md](02-attribute-schema.md).

### Tranche 3 — Fondation des boutiques

Tables : `stores`, `store_users`, `store_categories`.

Implémentée et commitée sur `feature/business-domain-foundation`. Les trois migrations, les modèles, le service transactionnel de création, les Policies et les tests sont intégrés. Les migrations ont été exécutées localement et les 23 tests de `StoreFoundationTest` passent sur PostgreSQL.

Document : [03-store-foundation-schema.md](03-store-foundation-schema.md).

## Documents de conception

- [Domaines et catégories modèles](01-reference-domain-schema.md).
- [Caractéristiques modèles](02-attribute-schema.md).
- [Fondation des boutiques](03-store-foundation-schema.md).
- [Domaine capillaire](../requirements/catalogue/domains/haircare.md).
- [Caractéristiques du domaine capillaire](../requirements/catalogue/domains/haircare-attributes.md).

## Progression prévue

1. Domaines, versions et catégories modèles.
2. Définitions et associations de caractéristiques.
3. Boutiques, membres et catégories locales.
4. Produits, variantes, valeurs de caractéristiques et compositions.
5. Images et médias.
6. Gestion commerciale : stocks, achats, ventes, inventaires et fournisseurs.

## Principes communs

- PostgreSQL est la base de référence.
- Les migrations sont additives ; ne pas utiliser `migrate:fresh` sur la base de développement.
- Les tests utilisent la base PostgreSQL dédiée `myshop_v2_test` et ne doivent pas toucher à `myshop_v2`.
- Les configurations de domaine publiées sont immuables ; une évolution officielle passe par une nouvelle version.
- Les catégories et caractéristiques modèles sont communes ; les données opérationnelles futures sont cloisonnées par `store_id`.
- Les valeurs de caractéristiques des produits et des variantes sont distinctes selon leur portée.
