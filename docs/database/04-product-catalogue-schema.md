# MyShop 2.0 — Fondation du catalogue de produits

- **Document :** 04-product-catalogue-schema.md
- **Version de conception :** 1.0
- **Statut :** Conception validée — paquet complet d’implémentation préparé ; validation locale à effectuer
- **SGBD :** PostgreSQL
- **Dépendances :** domaines, attributs et boutiques

> Ce document prépare la quatrième tranche métier. Il ne signifie pas que les migrations ou le code ont déjà été créés. Les tables existantes restent intactes ; les évolutions nécessaires seront réalisées par migrations additives.

## 1. Objectif et périmètre

Cette tranche permet à une boutique de créer des fiches produits, de définir les unités vendues séparément, de saisir les caractéristiques structurées et, lorsque cela est utile, de décrire le contenu d'un paquet.

Elle comprend cinq tables :

| Table | Responsabilité |
|---|---|
| `products` | Fiche générale d'un produit appartenant à une boutique. |
| `product_variants` | Unités commercialisables avec prix et référence éventuelle. |
| `product_attribute_values` | Valeurs de caractéristiques portées par la fiche produit. |
| `variant_attribute_values` | Valeurs de caractéristiques portées par une variante. |
| `product_variant_components` | Composants qui décrivent le contenu d'une variante vendue en paquet. |

Cette tranche comprend également une migration additive sur `stores` pour ajouter `currency_code`.

Sont exclus : images et médias (tranche suivante), stocks, achats, ventes, inventaires, fournisseurs, prix d'achat, importation Excel/CSV et synchronisation avec myShop Online.

## 2. Décisions générales

1. Un produit appartient à une seule boutique et à une catégorie locale de cette même boutique.
2. Une boutique reste rattachée à une version précise du domaine métier.
3. Un produit possède au moins une variante, même lorsqu'aucune déclinaison n'est visible dans l'interface.
4. Le prix et le SKU appartiennent à la variante, jamais à la fiche produit.
5. Chaque produit possède exactement une variante principale (`is_default = TRUE`). L'unicité est garantie en base ; l'existence est garantie par le service transactionnel.
6. Les valeurs des caractéristiques sont séparées selon leur portée : produit ou variante.
7. Une caractéristique non renseignée ne crée pas de ligne de valeur. Une valeur inconnue explicitement prévue par le référentiel, comme `unconfirmed` pour `fiber_nature`, est enregistrée comme une vraie option.
8. Une composition décrit les éléments inclus dans une unité vendue ; elle ne représente pas des articles de stock séparés.
9. Les données sont cloisonnées par `store_id`. Les clés étrangères composites empêchent les rattachements entre boutiques.
10. L'archivage est préféré à la suppression physique des fiches et variantes utilisées.

## 3. Devise de la boutique

### 3.1 Évolution additive de `stores`

Ajouter à `stores` :

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `currency_code` | `VARCHAR(3)` | Non | `XOF` | Code de devise utilisé pour interpréter les prix de la boutique. |

Contraintes proposées :

- `CHECK (currency_code ~ '^[A-Z]{3}$')` ;
- valeur initiale et valeur par défaut : `XOF` ;
- les variantes ne répètent pas le code de devise : leur prix est toujours exprimé dans la devise de leur boutique.

Le contrôle de forme garantit trois lettres majuscules, pas l'appartenance à une liste officielle de devises. La validation applicative s'appuiera sur les devises prises en charge par MyShop.

### 3.2 Protection contre le changement accidentel de devise

La devise ne doit pas être modifiée par une mise à jour ordinaire de la boutique après l'enregistrement de prix : cela changerait l'interprétation des montants existants sans les convertir.

Règle proposée :

- en V1, la création de boutique utilise `XOF` par défaut ;
- une modification de devise, si elle devient nécessaire, passe par un service dédié ;
- ce service refuse le changement dès qu'un produit ou un prix existe, sauf si une procédure de conversion métier explicite est conçue.

Aucune table de devises ni conversion monétaire n'est créée dans cette tranche.

## 4. Table `products`

### 4.1 Responsabilité

`products` représente la fiche générale d'un article. Elle regroupe les informations communes aux variantes : désignation, marque et description.

Le produit ne porte ni prix ni SKU, puisque ces informations peuvent différer entre unités commercialisées.

### 4.2 Dictionnaire des champs

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `id` | `BIGINT` | Non | Généré | Identifiant technique. |
| `store_id` | `BIGINT` | Non | — | Boutique propriétaire. |
| `business_domain_version_id` | `BIGINT` | Non | — | Version de domaine utilisée par la boutique. |
| `store_category_id` | `BIGINT` | Non | — | Catégorie locale de classement. |
| `name` | `VARCHAR(200)` | Non | — | Désignation du produit. |
| `brand` | `VARCHAR(150)` | Oui | `NULL` | Marque ou libellé de marque, si connu. |
| `description` | `TEXT` | Oui | `NULL` | Description facultative. |
| `status` | `VARCHAR(20)` | Non | `draft` | État de la fiche : `draft`, `active` ou `archived`. |
| `created_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de création. |
| `updated_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de modification. |

### 4.3 Contraintes et index

- Clé primaire : `id`.
- Clé étrangère composite `(store_id, business_domain_version_id) → stores (id, business_domain_version_id)`, `ON DELETE RESTRICT`.
- Clé étrangère composite `(store_category_id, store_id) → store_categories (id, store_id)`, `ON DELETE RESTRICT`.
- Contrainte `UNIQUE (id, store_id, business_domain_version_id)` pour les références composites des tables dépendantes.
- `CHECK (status IN ('draft', 'active', 'archived'))`.
- `CHECK (BTRIM(name) <> '')`.
- Index `(store_id, status, created_at)` pour les listes de produits.
- Index `(store_id, store_category_id, status)` pour les produits d'une catégorie.

La cohérence de version est garantie par les deux références composites : la boutique et sa catégorie locale sont toutes deux rattachées à la même version de domaine. La catégorie doit en outre être active et sélectionnable (`is_active = TRUE` et `is_assignable = TRUE`) au moment de la création ou du reclassement ; ce contrôle dépend de plusieurs colonnes et relève du service applicatif.

### 4.4 Règles métier

- Le nom est obligatoire ; la marque et la description sont facultatives.
- Un même nom peut exister plusieurs fois dans une boutique : il ne constitue pas une clé unique.
- Le produit est créé en `draft` par défaut.
- Le passage à `active` exige une variante principale et toutes les caractéristiques requises par la configuration de la catégorie, sur la bonne portée.
- `archived` retire la fiche du parcours courant sans supprimer ses données.
- Les catégories personnalisées étant désactivées en V1, le service exige une `store_category` issue du référentiel de la boutique et sélectionnable.

## 5. Table `product_variants`

### 5.1 Responsabilité

Une variante représente une unité que la boutique commercialise séparément. Elle porte le prix de vente et, si elle existe, la référence SKU.

Un produit simple possède une variante technique principale, masquée dans l'interface. Si plusieurs configurations sont vendues séparément (par exemple 12, 14 et 16 pouces), chacune est une variante distincte.

### 5.2 Dictionnaire des champs

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `id` | `BIGINT` | Non | Généré | Identifiant technique. |
| `product_id` | `BIGINT` | Non | — | Produit parent. |
| `store_id` | `BIGINT` | Non | — | Boutique propriétaire, répétée pour les contraintes composites. |
| `business_domain_version_id` | `BIGINT` | Non | — | Version métier, répétée pour les contraintes composites. |
| `sku` | `VARCHAR(100)` | Oui | `NULL` | Référence interne de la variante. |
| `label` | `VARCHAR(150)` | Oui | `NULL` | Libellé facultatif de la déclinaison. |
| `price` | `NUMERIC(14,2)` | Non | — | Prix de vente dans la devise de la boutique. |
| `is_default` | `BOOLEAN` | Non | `FALSE` | Variante principale du produit. |
| `is_active` | `BOOLEAN` | Non | `TRUE` | Variante proposée à la commercialisation. |
| `created_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de création. |
| `updated_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de modification. |

### 5.3 Contraintes et index

- Clé primaire : `id`.
- Clé étrangère composite `(product_id, store_id, business_domain_version_id) → products (id, store_id, business_domain_version_id)`, `ON DELETE RESTRICT`.
- Contrainte `UNIQUE (id, store_id, business_domain_version_id)` pour les valeurs d'attributs et les composants.
- `CHECK (price > 0)`.
- `CHECK (sku IS NULL OR BTRIM(sku) <> '')`.
- `CHECK (label IS NULL OR BTRIM(label) <> '')`.
- Index unique partiel `(product_id) WHERE is_default = TRUE` : au plus une variante principale par produit.
- Index unique partiel sur `(store_id, UPPER(BTRIM(sku))) WHERE sku IS NOT NULL` : le même SKU ne peut pas être enregistré deux fois dans une boutique, même avec une différence de casse.
- Index `(product_id, is_active)` pour charger les variantes d'un produit.

Le contrôle « au moins une variante principale » ne peut pas être assuré par le seul index unique partiel. Le service transactionnel de création garantit qu'une variante principale est créée avec le produit. Les transitions de variantes vérifient qu'un produit ne se retrouve pas sans variante principale.

### 5.4 Règles métier

- Le prix est obligatoire et strictement positif.
- Le prix est exprimé dans `stores.currency_code` ; aucune devise n'est répétée dans cette table. Pour `XOF`, la validation applicative n'accepte pas de fraction décimale ; les autres devises suivront la précision configurée pour leur code.
- Le SKU est facultatif. Lorsqu'il existe, il est normalisé (suppression des espaces périphériques et comparaison sans distinction de casse) et unique dans la boutique.
- Le libellé est facultatif : l'interface peut présenter les variantes à partir de leurs caractéristiques.
- Une seule variante est principale (`is_default = TRUE`).
- Une variante inactive n'est pas proposée dans les nouveaux parcours de commercialisation, mais elle reste conservée.
- L'activation d'un produit exige au moins une variante commercialisable. La gestion de quantité disponible reste hors périmètre.

## 6. Valeurs des caractéristiques

Les deux tables ont une structure de valeur comparable, mais une clé propriétaire différente. Les tables restent séparées pour éviter une relation polymorphique fragile et pour permettre des clés étrangères réelles.

### 6.1 Stratégie de stockage typé

Les sept types définis dans `attribute_templates.data_type` sont répartis dans cinq colonnes de valeur :

| `data_type` | Colonne | Représentation |
|---|---|---|
| `text` | `value_text` | Texte libre. |
| `single_select` | `value_text` | Code stable de l'option sélectionnée. |
| `integer` | `value_integer` | Nombre entier. |
| `decimal` | `value_decimal` | Nombre décimal. |
| `measurement` | `value_decimal` | Nombre dans l'unité de référence de l'attribut. |
| `boolean` | `value_boolean` | Vrai ou faux. |
| `multi_select` | `value_jsonb` | Tableau JSONB de codes d'options. |

La table des valeurs ne répète pas `unit_code` : l'unité de référence est fournie par `attribute_templates.unit_code`. Par exemple, `length` utilise `in`, `net_weight` utilise `g` et `volume` utilise `ml`.

Une caractéristique sans valeur n'a aucune ligne dans la table correspondante. Pour `multi_select`, l'absence de sélection est représentée par l'absence de ligne, pas par un tableau vide.

### 6.2 Table `product_attribute_values`

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `id` | `BIGINT` | Non | Généré | Identifiant technique. |
| `product_id` | `BIGINT` | Non | — | Produit auquel appartient la valeur. |
| `store_id` | `BIGINT` | Non | — | Boutique, pour l'isolation référentielle. |
| `business_domain_version_id` | `BIGINT` | Non | — | Version de domaine du produit et de l'attribut. |
| `attribute_template_id` | `BIGINT` | Non | — | Caractéristique modèle. |
| `value_text` | `TEXT` | Oui | `NULL` | Texte libre ou code d'option unique. |
| `value_integer` | `BIGINT` | Oui | `NULL` | Valeur entière. |
| `value_decimal` | `NUMERIC(18,4)` | Oui | `NULL` | Valeur décimale ou mesure. |
| `value_boolean` | `BOOLEAN` | Oui | `NULL` | Valeur booléenne. |
| `value_jsonb` | `JSONB` | Oui | `NULL` | Tableau de codes pour un choix multiple. |
| `created_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de création. |
| `updated_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de modification. |

Contraintes et index :

- Clé étrangère composite `(product_id, store_id, business_domain_version_id) → products (id, store_id, business_domain_version_id)`, `ON DELETE RESTRICT`.
- Clé étrangère composite `(attribute_template_id, business_domain_version_id) → attribute_templates (id, business_domain_version_id)`, `ON DELETE RESTRICT`.
- `UNIQUE (product_id, attribute_template_id)` : une valeur produit par caractéristique.
- `CHECK (num_nonnulls(value_text, value_integer, value_decimal, value_boolean, value_jsonb) = 1)` : une seule représentation de valeur par ligne.
- `CHECK` exige un tableau JSONB non vide lorsque `value_jsonb` est utilisé.
- Index `(store_id, attribute_template_id)` et `(attribute_template_id)` selon les parcours de recherche prévus.

### 6.3 Table `variant_attribute_values`

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `id` | `BIGINT` | Non | Généré | Identifiant technique. |
| `product_variant_id` | `BIGINT` | Non | — | Variante à laquelle appartient la valeur. |
| `store_id` | `BIGINT` | Non | — | Boutique, pour l'isolation référentielle. |
| `business_domain_version_id` | `BIGINT` | Non | — | Version de domaine de la variante et de l'attribut. |
| `attribute_template_id` | `BIGINT` | Non | — | Caractéristique modèle. |
| `value_text` | `TEXT` | Oui | `NULL` | Texte libre ou code d'option unique. |
| `value_integer` | `BIGINT` | Oui | `NULL` | Valeur entière. |
| `value_decimal` | `NUMERIC(18,4)` | Oui | `NULL` | Valeur décimale ou mesure. |
| `value_boolean` | `BOOLEAN` | Oui | `NULL` | Valeur booléenne. |
| `value_jsonb` | `JSONB` | Oui | `NULL` | Tableau de codes pour un choix multiple. |
| `created_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de création. |
| `updated_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de modification. |

Contraintes et index :

- Clé étrangère composite `(product_variant_id, store_id, business_domain_version_id) → product_variants (id, store_id, business_domain_version_id)`, `ON DELETE RESTRICT`.
- Clé étrangère composite `(attribute_template_id, business_domain_version_id) → attribute_templates (id, business_domain_version_id)`, `ON DELETE RESTRICT`.
- `UNIQUE (product_variant_id, attribute_template_id)` : une valeur variante par caractéristique.
- Même contrainte `num_nonnulls(...) = 1` et même contrôle de forme JSONB que pour les valeurs produit.
- Index `(store_id, attribute_template_id)` et `(attribute_template_id)` selon les parcours de recherche prévus.

### 6.4 Validations applicatives communes

Les clés étrangères garantissent que le produit ou la variante et la caractéristique appartiennent à la même version de domaine. Les validations métier Laravel garantissent en complément que :

- `data_type` correspond à la colonne de valeur utilisée ;
- `single_select` contient un code présent dans `attribute_templates.options` ;
- chaque élément de `multi_select` est un code présent dans les options autorisées, sans doublon ;
- l'attribut est associé à la catégorie modèle de la boutique dans `category_attribute_templates` ;
- `value_scope = 'product'` pour `product_attribute_values` et `value_scope = 'variant'` pour `variant_attribute_values` ;
- la catégorie et la définition de caractéristique sont actives et appartiennent à la version de domaine de la boutique ; l'association catégorie-caractéristique correspondante existe.

`is_required` est une règle de saisie conditionnelle : un produit en brouillon peut être incomplet ; le passage à `active` vérifie que toutes les caractéristiques obligatoires sont présentes sur la bonne portée. Pour les caractéristiques obligatoires de portée variante, chaque variante destinée à être commercialisée doit avoir sa valeur.

Configuration capillaire déjà validée :

- `fiber_nature` est une caractéristique de portée `product` ; elle est obligatoire pour les quatre catégories de mèches/extensions et l'option `unconfirmed` reste autorisée ;
- `texture_style` est de portée `variant` ; elle peut donc varier d'une variante à l'autre ;
- longueur, couleur, poids net et volume restent des caractéristiques de variante lorsque le référentiel le prévoit.

## 7. Table `product_variant_components`

### 7.1 Responsabilité

Décrit les éléments inclus dans une variante vendue comme un paquet ou un ensemble. Une variante peut ne posséder aucune ligne de composition si son contenu n'a pas besoin d'être détaillé.

Exemples :

- `4 x 44''` : un composant « Lot de mèches », quantité 4, mesure 44, unité `in` ;
- `6 + 1 Skin` : un composant « Lot de mèches », quantité 6, et un composant « Skin », quantité 1 ;
- plusieurs longueurs contenues dans le même paquet : plusieurs lignes, une par composant/longueur.

### 7.2 Dictionnaire des champs

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `id` | `BIGINT` | Non | Généré | Identifiant technique. |
| `product_variant_id` | `BIGINT` | Non | — | Variante décrite. |
| `store_id` | `BIGINT` | Non | — | Boutique, pour l'isolation référentielle. |
| `business_domain_version_id` | `BIGINT` | Non | — | Version métier, répétée pour la clé étrangère composite. |
| `component_label` | `VARCHAR(150)` | Non | — | Nom du composant inclus. |
| `quantity` | `INTEGER` | Non | `1` | Nombre d'éléments de ce type dans le paquet. |
| `measure_value` | `NUMERIC(18,4)` | Oui | `NULL` | Mesure unitaire du composant, si pertinente. |
| `measure_unit_code` | `VARCHAR(20)` | Oui | `NULL` | Unité de `measure_value`, par exemple `in`. |
| `sort_order` | `INTEGER` | Non | `0` | Ordre d'affichage des lignes. |
| `notes` | `TEXT` | Oui | `NULL` | Précision facultative. |
| `created_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de création. |
| `updated_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de modification. |

Contraintes et index :

- Clé étrangère composite `(product_variant_id, store_id, business_domain_version_id) → product_variants (id, store_id, business_domain_version_id)`, `ON DELETE RESTRICT`.
- `CHECK (BTRIM(component_label) <> '')`.
- `CHECK (quantity > 0)`.
- `CHECK (sort_order >= 0)`.
- `CHECK ((measure_value IS NULL AND measure_unit_code IS NULL) OR (measure_value IS NOT NULL AND measure_value > 0 AND measure_unit_code IS NOT NULL AND BTRIM(measure_unit_code) <> ''))`.
- Index `(product_variant_id, sort_order, id)`.

La table est volontairement générique : elle ne crée pas un catalogue de composants séparé. Les valeurs `component_label` sont des libellés descriptifs saisis à partir du contenu réel du paquet. Un futur module de stock pourra modéliser des composants référencés séparément si un besoin apparaît.

## 8. Vue relationnelle simplifiée

```mermaid
erDiagram
    STORES ||--o{ PRODUCTS : possede
    STORE_CATEGORIES ||--o{ PRODUCTS : classe
    PRODUCTS ||--|{ PRODUCT_VARIANTS : commercialise
    PRODUCTS ||--o{ PRODUCT_ATTRIBUTE_VALUES : decrit
    PRODUCT_VARIANTS ||--o{ VARIANT_ATTRIBUTE_VALUES : decrit
    PRODUCT_VARIANTS ||--o{ PRODUCT_VARIANT_COMPONENTS : compose
    ATTRIBUTE_TEMPLATES ||--o{ PRODUCT_ATTRIBUTE_VALUES : definit
    ATTRIBUTE_TEMPLATES ||--o{ VARIANT_ATTRIBUTE_VALUES : definit
```

Le diagramme est conceptuel. Les migrations détailleront les clés étrangères composites `(store_id, business_domain_version_id)` et les contraintes d'unicité décrites dans chaque section.

## 9. Services applicatifs et atomicité

Les opérations multi-tables passent par des services transactionnels, pas par une succession de créations indépendantes depuis le contrôleur.

### 9.1 Création d'un produit

Le service de création :

1. vérifie l'appartenance active de l'utilisateur à la boutique et son rôle `manager` ;
2. vérifie que la boutique est active ;
3. vérifie que la catégorie locale appartient à la boutique, est active et sélectionnable ;
4. crée la fiche produit en `draft` ;
5. crée au moins une variante, marquée `is_default = TRUE` ;
6. enregistre les valeurs d'attributs reçues, après validation de leur type, portée, options et catégorie ;
7. enregistre les composants de chaque variante, si la composition est fournie ;
8. valide l'ensemble et commit la transaction.

Si une variante, une valeur d'attribut ou une ligne de composition est invalide, toute la transaction est annulée : il ne reste pas de produit incomplet créé par une opération partielle.

### 9.2 Activation et archivage

Le passage du produit de `draft` à `active` vérifie :

- la présence d'au moins une variante active ;
- la présence de la variante principale ;
- toutes les caractéristiques obligatoires définies pour la catégorie, sur leur portée respective ;
- la cohérence des valeurs de sélection avec les options autorisées.

L'archivage ne supprime ni la fiche, ni ses variantes, ni leurs valeurs. Les suppressions physiques restent restrictives.

## 10. Ordre des migrations

Les migrations sont additives et respectent les dépendances suivantes :

1. ajouter `currency_code` à `stores` ;
2. créer `products` ;
3. créer `product_variants` ;
4. créer `product_attribute_values` ;
5. créer `variant_attribute_values` ;
6. créer `product_variant_components`.

Les noms définitifs des migrations seront générés avec Artisan au moment de l'implémentation. Aucune migration déjà exécutée ne sera modifiée ni supprimée.

## 11. Modèles Eloquent attendus

- `Product` : appartient à `Store` et `StoreCategory` ; possède plusieurs `ProductVariant` et `ProductAttributeValue`.
- `ProductVariant` : appartient à `Product` ; possède plusieurs `VariantAttributeValue` et `ProductVariantComponent`.
- `ProductAttributeValue` : appartient à `Product` et `AttributeTemplate`.
- `VariantAttributeValue` : appartient à `ProductVariant` et `AttributeTemplate`.
- `ProductVariantComponent` : appartient à `ProductVariant`.

Les relations devront préserver les portées `store_id` et les scopes applicatifs. L'accès à un produit doit toujours être autorisé dans le contexte de sa boutique.

## 12. Critères d'acceptation

### Structure et intégrité

- Une migration additive ajoute `stores.currency_code`, avec `XOF` par défaut.
- Les cinq tables du catalogue sont créées sans modifier les migrations antérieures.
- Un produit ne peut pas référencer une boutique et une catégorie locale incohérentes.
- Un produit, une variante ou une valeur d'attribut ne peut pas être rattaché à une autre boutique.
- Une variante ne peut pas être rattachée à un produit d'une autre boutique ou version.
- Un prix nul ou négatif est refusé.
- Un SKU non vide est unique sans distinction de casse dans une boutique.
- Deux variantes principales ne peuvent pas exister pour le même produit.
- Une valeur d'attribut ne peut enregistrer qu'une représentation typée à la fois.
- Une caractéristique ne peut être enregistrée qu'une fois par produit ou variante.
- Une ligne de composition possède une quantité positive ; sa mesure et son unité sont toutes deux présentes ou toutes deux absentes.

### Services et règles métier

- La création d'un produit crée sa variante principale dans la même transaction.
- Une erreur de validation de variante, d'attribut ou de composition annule toute la création.
- Les catégories inactives ou non sélectionnables ne peuvent pas recevoir de nouveaux produits.
- Les types de valeurs, les options, les portées et les associations de catégorie sont vérifiés par le service applicatif.
- Les caractéristiques obligatoires sont vérifiées au passage du produit à `active`.
- La devise d'une boutique ne peut pas être modifiée par une mise à jour ordinaire après qu'un prix a été enregistré.
- Les requêtes et Policies isolent les produits dans la boutique autorisée.

### Jeux de tests métier

Les tests devront couvrir au minimum : produit simple avec variante principale, produit avec variantes multiples, longueurs vendues séparément, paquet multi-composants, attributs de portée produit et variante, valeur `unconfirmed`, SKU en doublon avec différence de casse, prix invalide, mauvaise catégorie, mauvaise portée d'attribut, options de sélection invalides, rollback complet et isolation entre deux boutiques.

## 13. Hors périmètre confirmé

- `product_images` et gestion des fichiers ;
- stock, mouvements, achats, ventes et inventaires ;
- fournisseurs, coût d'achat et marges calculées ;
- import Excel/CSV ;
- attributs personnalisés par boutique ;
- catégories personnalisées (toujours désactivées en V1) ;
- publication et synchronisation avec myShop Online.

---

## 14. Décisions validées

Les décisions suivantes sont validées pour la V1 et constituent la référence de conception des migrations :

1. Les états d'un produit sont `draft`, `active`, `archived` ; la création démarre en `draft`.
2. Le prix est `NUMERIC(14,2)` et doit être strictement positif.
3. Le SKU est facultatif et unique dans une boutique, sans distinction de casse.
4. Les caractéristiques sont stockées dans des colonnes typées (`value_text`, `value_integer`, `value_decimal`, `value_boolean`, `value_jsonb`) ; les validations qui comparent la valeur à `data_type`, aux options, à la catégorie et à la portée sont effectuées par Laravel.
5. Les caractéristiques obligatoires sont imposées au passage du produit à `active`, et non au stade `draft`.
6. Une composition est une liste de lignes comportant un libellé libre, une quantité et une mesure/unité facultatives.
7. La devise est fixée à `XOF` par défaut et n'est pas modifiable par une mise à jour ordinaire après enregistrement de prix.


## 15. Correspondance avec le paquet d’implémentation

Le paquet complet comprend les six migrations, les cinq modèles du catalogue, la mise à jour des modèles `Store` et `StoreCategory`, les services `CreateProduct` et `ChangeProductStatus`, la `ProductPolicy`, l’enregistrement de cette Policy, la prise en charge de `currency_code` dans `CreateStore` et `ProductCatalogueFoundationTest`. Les tests et migrations doivent encore être exécutés dans le dépôt local sur PostgreSQL avant que la tranche soit déclarée implémentée et validée.
