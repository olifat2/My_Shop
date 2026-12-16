# Catalogue — Conception technique

- **Projet :** MyShop 2.0
- **Version du document :** 1.1
- **Statut :** Conception métier validée comme base de travail ; schéma SQL détaillé par étapes
- **Périmètre :** Domaines versionnés, boutiques, catégories, caractéristiques, produits, variantes, compositions et images

## 1. Objectif de conception

Le catalogue est générique dans sa structure et spécialisé par configuration métier. Le noyau Laravel commun gère les mêmes concepts pour toutes les boutiques ; les domaines définis par MyShop déterminent les catégories modèles, les caractéristiques, les formulaires et les validations.

Le premier domaine implémenté sera « Mèches et produits capillaires ».

## 2. Principes validés

1. Les domaines d'activité disponibles sont préparés et maintenus par MyShop.
2. Une boutique choisit un domaine disponible ; la création libre de domaine est reportée.
3. Chaque domaine possède des versions de configuration. Une boutique est rattachée à une version précise, afin que les évolutions futures ne modifient pas silencieusement sa configuration.
4. Chaque version fournit des modèles de catégories et de caractéristiques.
5. Une boutique adopte les catégories qui lui conviennent et peut en ajouter. Ses catégories restent propres à sa boutique.
6. Les caractéristiques initiales sont prédéfinies par MyShop et associées aux catégories pertinentes. Les caractéristiques personnalisées sont reportées.
7. Les catégories restent peu profondes : au maximum une famille et un niveau de catégorie/sous-catégorie dans la première version.
8. Produit, variante commercialisée et composition de conditionnement sont trois notions distinctes.
9. Le prix de vente et la référence d'une unité vendue sont portés par la variante.
10. Un produit simple possède une variante principale gérée automatiquement et masquée dans l'interface.
11. Les photos sont stockées dans le stockage de fichiers ; leurs métadonnées sont conservées en base.
12. Les quantités et mouvements de stock ne font pas partie du catalogue courant.

## 3. Modèle conceptuel et noms retenus

Les noms ci-dessous distinguent le nom du modèle Eloquent et le nom de la table physique.

### 3.1 Référentiel de domaine

| Modèle Eloquent | Table physique | Responsabilité |
|---|---|---|
| `BusinessDomain` | `business_domains` | Domaine d'activité administré par MyShop. |
| `BusinessDomainVersion` | `business_domain_versions` | Version immuable, une fois publiée, de la configuration du domaine. |
| `CategoryTemplate` | `category_templates` | Catégorie officielle proposée par une version du domaine. |
| `AttributeTemplate` | `attribute_templates` | Définition système d'une caractéristique disponible dans une version du domaine. |
| `CategoryAttributeTemplate` | `category_attribute_templates` | Association entre une catégorie modèle et une caractéristique, avec ses règles d'application. |

Une version de domaine regroupe les catégories et caractéristiques modèles. La future table `stores` référencera `business_domain_version_id`, pas simplement `business_domain_id`.

### 3.2 Données propres à une boutique

| Modèle Eloquent | Table physique | Responsabilité |
|---|---|---|
| `Store` | `stores` | Boutique et version de domaine sélectionnée. |
| `StoreUser` | `store_users` | Association entre un compte utilisateur et une boutique, avec rôle propre à cette boutique. |
| `StoreCategory` | `store_categories` | Catégorie utilisée par la boutique, issue d'un modèle officiel ou créée localement. |

Une catégorie de boutique peut conserver une référence facultative vers son modèle source. Une modification d'une catégorie de boutique ne modifie jamais le modèle officiel du domaine.

### 3.3 Catalogue produit

| Modèle Eloquent | Table physique | Responsabilité |
|---|---|---|
| `Product` | `products` | Fiche générale d'un article appartenant à une boutique et à une catégorie de cette boutique. |
| `ProductVariant` | `product_variants` | Unité commercialisable d'un produit, avec sa référence et son prix. |
| `ProductAttributeValue` | `product_attribute_values` | Valeur d'une caractéristique au niveau produit. |
| `VariantAttributeValue` | `variant_attribute_values` | Valeur d'une caractéristique au niveau variante. |
| `ProductVariantComponent` | `product_variant_components` | Élément constitutif d'une unité vendue (composition de paquet). |
| `ProductImage` | `product_images` | Métadonnées d'une image associée à un produit et éventuellement à une variante. |

Les deux tables de valeurs d'attributs sont séparées : une valeur portée par le produit n'est pas mélangée à une valeur portée par une variante. Les composants de conditionnement sont des lignes relationnelles ; un champ JSONB peut éventuellement conserver des détails complémentaires, mais ne remplace pas les données structurées utiles aux recherches et aux validations.

## 4. Règles de modélisation des produits capillaires

### 4.1 Longueurs

Les longueurs sont stockées comme des valeurs numériques avec une unité explicite. Pour les emballages observés, `11''` signifie 11 pouces : valeur `11`, unité `in`.

Le champ de l'ancien classeur intitulé `Height (cm)` ne doit pas être repris tel quel sans contrôle : les emballages expriment certaines longueurs en pouces.

### 4.2 Couleur

`T1B/27#` est une indication de couleur. Elle doit être enregistrée dans une caractéristique de couleur ou de code couleur, et non dans le style/texture.

### 4.3 Composition de paquet

`4 x 44''` signifie quatre lots de mèches, chaque lot mesurant 44 pouces. La composition doit donc représenter un composant « lot de mèches », quantité 4, longueur 44, unité `in`.

Un paquet comprenant des longueurs différentes possède plusieurs lignes de composition. Une mention comme `6 + 1 Skin` peut être décrite par des lignes distinctes (six lots de mèches et un composant Skin), sous réserve de la signification exacte indiquée par l'emballage.

### 4.4 Variantes séparées

Si le même modèle existe en 12, 14 et 16 pouces, vendus séparément, il s'agit de variantes distinctes. Chaque variante peut posséder son prix et sa référence propres.

### 4.5 Matière / nature de fibre

Valeurs possibles : cheveux humains, fibre synthétique, mélange, non confirmé.

Une mention commerciale telle que « Natural » imprimée sur l'emballage ne suffit pas, à elle seule, à certifier la composition. La mention d'emballage doit pouvoir être conservée séparément de la matière vérifiée.

Le Kanekalon est classé dans la famille des fibres et mèches à tresser ; sa composition matérielle est renseignée selon l'information fiable portée par le conditionnement.

## 5. Types de données des caractéristiques

Le référentiel doit prendre en charge au minimum : texte court, nombre entier, nombre décimal, booléen, choix unique, choix multiple lorsque nécessaire, mesure numérique avec unité.

Les options de liste sont contrôlées par MyShop. Les unités sont normalisées. Les valeurs d'attribut produit et variante sont stockées séparément dans `product_attribute_values` et `variant_attribute_values`. La stratégie physique précise des colonnes de valeurs et de leurs index sera décidée dans la conception de ces tables ; elle doit garantir validation et requêtabilité.

## 6. Relations conceptuelles

```mermaid
erDiagram
    BUSINESS_DOMAINS ||--o{ BUSINESS_DOMAIN_VERSIONS : possede
    BUSINESS_DOMAIN_VERSIONS ||--o{ CATEGORY_TEMPLATES : propose
    BUSINESS_DOMAIN_VERSIONS ||--o{ ATTRIBUTE_TEMPLATES : definit
    CATEGORY_TEMPLATES ||--o{ CATEGORY_ATTRIBUTE_TEMPLATES : configure
    ATTRIBUTE_TEMPLATES ||--o{ CATEGORY_ATTRIBUTE_TEMPLATES : associe
    BUSINESS_DOMAIN_VERSIONS ||--o{ STORES : configure
    STORES ||--o{ STORE_CATEGORIES : organise
    STORES ||--o{ PRODUCTS : possede
    STORE_CATEGORIES ||--o{ PRODUCTS : classe
    PRODUCTS ||--|{ PRODUCT_VARIANTS : commercialise
    PRODUCTS ||--o{ PRODUCT_ATTRIBUTE_VALUES : decrit
    PRODUCT_VARIANTS ||--o{ VARIANT_ATTRIBUTE_VALUES : decrit
    PRODUCT_VARIANTS ||--o{ PRODUCT_VARIANT_COMPONENTS : compose
    PRODUCTS ||--o{ PRODUCT_IMAGES : illustre
```

Ce diagramme reste conceptuel. Les clés étrangères composites, contraintes, index et cardinalités physiques seront spécifiés dans les documents de base de données et les migrations correspondantes.

## 7. Règles d'intégrité et d'isolation

- Un produit et sa catégorie doivent appartenir à la même boutique.
- Une boutique ne peut adopter que des modèles de catégories provenant de la version de domaine à laquelle elle est rattachée.
- Une catégorie enfant doit appartenir à la même boutique que sa catégorie parente.
- Les associations catégorie-caractéristique doivent provenir de la configuration métier applicable.
- Une variante appartient à un seul produit.
- Le prix de vente doit être positif ; une validation Laravel fournit un retour immédiat et une contrainte `CHECK` PostgreSQL protège également les données au niveau de la base.
- Une seule variante principale est autorisée par produit. Cette règle sera protégée par un index unique partiel sur `product_id` lorsque `is_default = TRUE`.
- La référence SKU est unique dans le périmètre de la boutique, et non globalement : l'unicité porte sur la boutique et le SKU.
- Une image associée à une variante doit appartenir au même produit que cette variante.
- Les suppressions physiques ne doivent pas entraîner la perte involontaire de données de catalogue ; l'archivage est privilégié lorsque l'historique ou des relations existent.
- Toute requête applicative doit être scoppée à la boutique autorisée.

Les contraintes qui dépendent de plusieurs lignes (par exemple l'appartenance simultanée d'un produit et de sa catégorie à une même boutique) seront protégées par les clés étrangères composites adaptées, en plus des contrôles applicatifs.

## 8. Sécurité et multi-boutique

`users` représente les comptes de la plateforme. `store_users` porte l'appartenance à une boutique et le rôle de l'utilisateur dans cette boutique.

Le parcours de contrôle prévu est le suivant : authentification du compte (Laravel Sanctum pour l'API), vérification de l'appartenance à la boutique, autorisation par Policy, puis requête limitée au périmètre de cette boutique. Les clés étrangères et contraintes composites PostgreSQL protègent la cohérence référentielle même en cas d'erreur applicative. Le recours à la sécurité par ligne PostgreSQL (RLS) pourra être évalué ultérieurement comme protection supplémentaire.

## 9. Hors périmètre

- Stock courant, emplacements, mouvements, approvisionnements, ventes et inventaires.
- Prix d'achat et coûts d'approvisionnement.
- Personnalisation des caractéristiques par les boutiques.
- Création libre de domaines d'activité.
- Synchronisation avec myShop Online et workflow de publication.
- Importation Excel/CSV du catalogue.

## 10. Étapes de conception et d'implémentation

1. Référentiel des domaines et catégories : `business_domains`, `business_domain_versions`, `category_templates`.
2. Référentiel des caractéristiques : `attribute_templates`, `category_attribute_templates`.
3. Boutiques et catégories adoptées : `stores`, `store_users`, `store_categories`.
4. Catalogue : produits, variantes, valeurs d'attributs, compositions et images.

Chaque tranche doit disposer de ses migrations, modèles Eloquent, contraintes, seeders et tests avant de passer à la suivante. Les migrations sont additives : les migrations Laravel déjà exécutées ne sont pas supprimées ni réinitialisées.
