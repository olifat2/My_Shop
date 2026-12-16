# ADR-0005 — Fondation du catalogue de produits

- **Statut :** Acceptée pour la V1 ; implémentation préparée, validation locale à effectuer
- **Date :** 2026-12-15

## Contexte

Les boutiques doivent gérer un catalogue multi-domaines sans mélanger les données propres à chaque boutique. Les domaines et catégories sont versionnés par MyShop ; les boutiques disposent de copies locales de catégories et d'un référentiel de caractéristiques commun.

## Décisions

1. Une fiche `Product` décrit le produit général ; une `ProductVariant` décrit chaque unité vendue séparément.
2. Chaque produit possède au moins une variante et exactement une variante principale. Le service de création choisit la première par défaut si aucune n'est explicitement sélectionnée ; PostgreSQL interdit plusieurs variantes principales.
3. Le prix et le SKU appartiennent à la variante. Le SKU est facultatif et unique par boutique sans distinction de casse.
4. La devise appartient à la boutique dans `stores.currency_code`, avec `XOF` par défaut. Les prix héritent de cette devise. Une mise à jour ordinaire ne peut pas changer la devise dès qu'un produit est créé.
5. Les valeurs de caractéristiques sont stockées dans deux tables distinctes selon leur portée (`product_attribute_values` et `variant_attribute_values`) et dans des colonnes typées.
6. Laravel contrôle la correspondance entre type de caractéristique, valeur, options, catégorie, version du domaine et portée. PostgreSQL garantit les références composites et l'unicité d'une seule représentation de valeur.
7. Les caractéristiques obligatoires sont vérifiées au passage du brouillon à `active`, et non lors de la création d'un brouillon.
8. La composition d'une unité vendue est décrite par des lignes libres dans `product_variant_components` (libellé, quantité, mesure/unité facultatives). Elle n'est pas un stock de composants.
9. Création du produit, des variantes, des valeurs et des composants : une transaction atomique. Une erreur annule l'ensemble.
10. Les opérations de catalogue sont autorisées uniquement à la gérante active de la boutique via `ProductPolicy` et sont cloisonnées avec `store_id`.
11. L'archivage remplace la suppression physique dans le parcours V1.

## Conséquences

- Les tables `product_images`, les fichiers, les stocks, achats, ventes, fournisseurs et imports sont reportés.
- Les tests PHPUnit doivent être exécutés sur `myshop_v2_test` après application des migrations dans l'environnement local.
- Les migrations des tranches précédentes restent intactes ; cette évolution est strictement additive.
