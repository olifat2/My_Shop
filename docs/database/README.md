# Conception de la base de données

- **Projet :** MyShop 2.0
- **SGBD retenu :** PostgreSQL
- **Principe :** les migrations Laravel constituent la source de vérité de la structure réellement déployée.

## État des tranches métier

### Tranche 1 — Domaines et catégories modèles

Tables : `business_domains`, `business_domain_versions`, `category_templates`.

Cette tranche a été implémentée localement, migrée sur la base de développement et testée sur PostgreSQL, selon les validations effectuées dans l'environnement local. Le seeder `HaircareDomainSeeder` crée le domaine `haircare`, sa version initiale `1.0.0` en brouillon et 23 catégories modèles : 7 familles et 16 catégories finales.

Document de conception : [01-reference-domain-schema.md](01-reference-domain-schema.md).

### Tranche 2 — Caractéristiques modèles

Tables : `attribute_templates`, `category_attribute_templates`.

Cette tranche est préparée dans le code et sa spécification est décrite dans [02-attribute-schema.md](02-attribute-schema.md). Le seeder `HaircareAttributeSeeder` crée 15 définitions et 87 associations avec les 16 catégories finales du domaine capillaire.

La migration et les tests Laravel de cette tranche doivent encore être exécutés et validés dans l'environnement local avant de considérer l'implémentation comme confirmée.

Document de répartition : [haircare-attributes.md](../requirements/catalogue/domains/haircare-attributes.md).

## Documents de conception

- [Référentiel des domaines et catégories — première tranche](01-reference-domain-schema.md).
- [Référentiel des caractéristiques — deuxième tranche](02-attribute-schema.md).
- [Configuration du domaine capillaire](../requirements/catalogue/domains/haircare.md).
- [Répartition des caractéristiques du domaine capillaire](../requirements/catalogue/domains/haircare-attributes.md).

## Progression prévue

1. **Référentiel du domaine :** `business_domains`, `business_domain_versions`, `category_templates` — première tranche.
2. **Référentiel des caractéristiques :** `attribute_templates`, `category_attribute_templates` — deuxième tranche.
3. **Espace boutique :** `stores`, `store_users`, `store_categories` — tranche ultérieure.
4. **Catalogue produit :** `products`, `product_variants`, valeurs d'attributs, compositions et images — tranches ultérieures.
5. **Gestion commerciale :** stocks, achats, ventes, inventaires et fournisseurs — tranches ultérieures.

Cette liste décrit l'ordre de conception et de développement ; elle ne signifie pas que les tables des tranches ultérieures existent déjà.

## Principes d'architecture

- PostgreSQL est la base de référence pour le développement et la production.
- Les migrations Laravel sont la source de vérité du schéma réellement déployé.
- Les configurations publiées sont immuables ; une évolution officielle passe par une nouvelle version.
- Les catégories et caractéristiques modèles d'une version doivent appartenir à la même version de domaine.
- Les valeurs des caractéristiques produit et variante seront stockées séparément.
- Les portées `product` et `variant` sont définies par l'association entre une catégorie et une caractéristique.
- Les migrations de développement sont additives. Ne pas utiliser `migrate:fresh` sur la base de développement existante.
- Les tests utilisent une base PostgreSQL dédiée (`myshop_v2_test`) et ne doivent pas toucher à `myshop_v2`.
