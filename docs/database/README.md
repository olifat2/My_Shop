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

Implémentée, commitée et validée localement avec les migrations et les 23 tests de `StoreFoundationTest`.

Document : [03-store-foundation-schema.md](03-store-foundation-schema.md).

### Tranche 4 — Fondation du catalogue

Évolution additive de `stores` (`currency_code`) et tables `products`, `product_variants`, `product_attribute_values`, `variant_attribute_values`, `product_variant_components`.

Implémentée et commitée. Les tests ciblés et la suite locale ont été confirmés comme réussis.

Document : [04-product-catalogue-schema.md](04-product-catalogue-schema.md).

### Tranche 5 — Images des produits et variantes

Une migration ajoute une clé unique composite complémentaire à `product_variants` et crée `product_images`.

Paquet préparé : migration, modèle Eloquent, relations sur `Product` et `ProductVariant`, Policy, services de téléversement/principal/réorganisation/suppression, tests et documentation. L'exécution PostgreSQL et les tests dans l'environnement local restent à confirmer.

Document : [05-product-images-schema.md](05-product-images-schema.md).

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
- Les catégories et caractéristiques modèles sont communes ; les données opérationnelles sont cloisonnées par `store_id`.
- Les valeurs de caractéristiques des produits et des variantes sont distinctes selon leur portée.
- Les images sont conservées sur le disque privé ; aucun chemin de stockage ne doit être exposé comme URL publique directe.
