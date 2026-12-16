# Catalogue — périmètre technique de la tranche 4

Ce document complète [la présentation fonctionnelle](catalogue-overview.md), [la conception technique générale](catalogue-technical-design.md) et le [schéma de la tranche 4](../../database/04-product-catalogue-schema.md).

## Fichiers applicatifs

### Modèles

- `Product` : fiche du catalogue, statut et relations vers boutique, catégorie, variantes et valeurs produit.
- `ProductVariant` : prix, SKU, indicateur principal, valeurs de variante et composants.
- `ProductAttributeValue` et `VariantAttributeValue` : valeurs typées correspondant à la portée prévue par le référentiel.
- `ProductVariantComponent` : composant de conditionnement.
- `Store` et `StoreCategory` : ajout des relations `products`; `Store` expose `currency_code`.

### Services

`CreateProduct` reçoit la gérante, la boutique et un tableau de saisie. Les attributs sont indexés par code stable (`fiber_nature`, `texture_style`, `length`, etc.). Le service vérifie l'appartenance active, la boutique, la catégorie sélectionnable, le type/portée/options des attributs, le SKU, la devise et la structure des composants. Il crée ensuite toutes les lignes dans une transaction.

Exemple de structure d'entrée :

```php
[
    'store_category_id' => 123,
    'name' => 'X-Pression',
    'status' => 'draft',
    'attributes' => [
        'fiber_nature' => 'unconfirmed',
    ],
    'variants' => [[
        'sku' => 'XP-BW-44',
        'label' => 'Body Wave 44 pouces',
        'price' => 12500,
        'attributes' => [
            'texture_style' => 'body_wave',
            'length' => 44,
        ],
        'components' => [[
            'component_label' => 'Lot de mèches',
            'quantity' => 4,
            'measure_value' => 44,
            'measure_unit_code' => 'in',
        ]],
    ]],
]
```

`ChangeProductStatus` autorise la transition `draft → active` lorsque la variante principale, au moins une variante active et les caractéristiques obligatoires de la catégorie sont présentes. Un produit actif peut être archivé ; un produit archivé n'est pas réactivable dans le parcours V1.

### Autorisations

`ProductPolicy` autorise la lecture, la création et la modification à la gérante active de la boutique. La suppression physique est refusée ; l'archivage est l'opération prévue.

## Tests

`tests/Feature/ProductCatalogueFoundationTest.php` couvre la création simple, les variantes multiples, les valeurs typées, les compositions, le caractère obligatoire à l'activation, les erreurs de portée/options, le SKU insensible à la casse, l'isolation, les contraintes PostgreSQL et la devise.

Les tests ne doivent être exécutés que via la configuration PHPUnit pointant vers `myshop_v2_test`.

## Absence de seeder de produits

Aucun jeu de produits réels ou fictifs n'est ajouté au seeder de production. Les fiches et tarifs appartiennent aux boutiques ; les tests créent leurs données de manière isolée.
