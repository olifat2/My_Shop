# Référentiel des caractéristiques

- **Projet :** MyShop 2.0
- **Version :** 1.0
- **Statut :** Conception détaillée de la deuxième tranche métier
- **Périmètre :** `attribute_templates`, `category_attribute_templates`
- **SGBD cible :** PostgreSQL
- **Migrations Laravel prévues :**
  - `2026_12_10_000001_create_attribute_templates_table`
  - `2026_12_10_000002_create_category_attribute_templates_table`

> Ce document complète le [référentiel des domaines et catégories](01-reference-domain-schema.md), qui décrit les trois premières tables métier. Cette deuxième tranche définit les caractéristiques modèles et leur association aux catégories. Elle ne stocke pas encore les valeurs renseignées pour les produits ou les variantes.

## 1. Objectif et place dans l'architecture

Une version de domaine regroupe désormais trois éléments de configuration :

- les catégories modèles (`category_templates`) ;
- les définitions de caractéristiques (`attribute_templates`) ;
- les associations entre catégories et caractéristiques (`category_attribute_templates`).

Une caractéristique est définie une seule fois dans une version du domaine. Elle peut ensuite être réutilisée par plusieurs catégories. L'association précise comment cette caractéristique doit être proposée dans le formulaire de saisie : portée produit ou variante, caractère obligatoire ou facultatif, ordre d'affichage.

Les caractéristiques modèles appartiennent à MyShop. Elles constituent un référentiel commun proposé aux boutiques du domaine. Les valeurs effectivement saisies dans les fiches produits et les variantes seront stockées dans des tables ultérieures.

| Table | Rôle |
|---|---|
| `attribute_templates` | Définitions des caractéristiques disponibles dans une version du domaine. |
| `category_attribute_templates` | Association d'une caractéristique à une catégorie et définition de ses règles de saisie. |

Relations avec les trois premières tables :

```mermaid
erDiagram
    BUSINESS_DOMAINS ||--o{ BUSINESS_DOMAIN_VERSIONS : possede
    BUSINESS_DOMAIN_VERSIONS ||--o{ CATEGORY_TEMPLATES : configure
    BUSINESS_DOMAIN_VERSIONS ||--o{ ATTRIBUTE_TEMPLATES : definit
    BUSINESS_DOMAIN_VERSIONS ||--o{ CATEGORY_ATTRIBUTE_TEMPLATES : configure
    CATEGORY_TEMPLATES ||--o{ CATEGORY_ATTRIBUTE_TEMPLATES : recoit
    ATTRIBUTE_TEMPLATES ||--o{ CATEGORY_ATTRIBUTE_TEMPLATES : associe
```

Les deux clés étrangères composites de `category_attribute_templates` garantissent que la catégorie et la caractéristique associées appartiennent à la même version du domaine.

## 2. Conventions générales

- Les tables et colonnes suivent les conventions de la première tranche : pluriel et `snake_case`.
- Les clés primaires sont des `BIGINT` générés (`$table->id()` dans Laravel).
- Les références vers les autres tables utilisent des colonnes `<entite>_id`.
- Les dates utilisent `TIMESTAMPTZ` via `$table->timestampsTz()`.
- Les suppressions référentielles sont restrictives (`ON DELETE RESTRICT`).
- Les codes techniques sont stables et indépendants des libellés affichés.
- Une définition de caractéristique appartient toujours à une version précise du domaine.
- Les caractéristiques ne sont pas associées directement aux familles racines : seules les catégories finales sélectionnables peuvent recevoir des caractéristiques.

## 3. Table `attribute_templates`

### 3.1 Responsabilité

Contient le référentiel des caractéristiques définies par MyShop pour une version déterminée d'un domaine.

Une caractéristique possède un code technique, un libellé, un type de donnée et, selon ce type, une unité ou une liste d'options. Elle ne contient pas la valeur d'un produit réel.

Exemples : `fiber_nature`, `texture_style`, `color_code`, `length`, `net_weight`, `volume`.

### 3.2 Dictionnaire des champs

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `id` | `BIGINT` | Non | Généré | Identifiant technique. |
| `business_domain_version_id` | `BIGINT` | Non | — | Version du domaine qui définit la caractéristique. |
| `code` | `VARCHAR(80)` | Non | — | Code technique stable et unique dans la version. |
| `name` | `VARCHAR(150)` | Non | — | Libellé affiché dans le formulaire. |
| `description` | `TEXT` | Oui | `NULL` | Aide ou précision facultative. |
| `data_type` | `VARCHAR(30)` | Non | — | Type de donnée parmi les sept types autorisés. |
| `unit_code` | `VARCHAR(20)` | Oui | `NULL` | Code de l'unité de référence, uniquement pour une mesure. |
| `options` | `JSONB` | Oui | `NULL` | Liste d'options pour les types `single_select` et `multi_select`. |
| `is_active` | `BOOLEAN` | Non | `TRUE` | Indique si la caractéristique est proposée dans les nouveaux formulaires. |
| `created_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de création. |
| `updated_at` | `TIMESTAMPTZ` | Oui | `NULL` | Dernière modification. |

### 3.3 Types de données autorisés

La colonne `data_type` accepte exclusivement les valeurs suivantes :

| Type | Usage | Exemple dans le domaine capillaire |
|---|---|---|
| `text` | Texte libre court | Mention d'emballage, code couleur, matière déclarée. |
| `integer` | Nombre entier | Nombre de pièces par paquet. |
| `decimal` | Nombre décimal sans unité imposée | Valeur numérique nécessitant des décimales. |
| `boolean` | Valeur vrai/faux | Propriété binaire éventuelle. |
| `single_select` | Un choix parmi des options contrôlées | Nature de la fibre, zone d'application. |
| `multi_select` | Plusieurs choix parmi des options contrôlées | Types de cheveux ciblés, bénéfices annoncés. |
| `measurement` | Valeur numérique exprimée dans une unité normalisée | Longueur, poids net, volume. |

Un `CHECK` PostgreSQL rejette tout type qui ne figure pas dans cette liste.

### 3.4 Options des listes — colonne `options`

Les types `single_select` et `multi_select` utilisent un tableau JSONB d'objets comprenant un code stable `value` et un libellé `label` :

```json
[
  {"value": "human_hair", "label": "Cheveux humains"},
  {"value": "synthetic", "label": "Fibre synthétique"},
  {"value": "mixed", "label": "Mélange"},
  {"value": "unconfirmed", "label": "Non confirmé"}
]
```

- `value` est le code stocké dans les futures valeurs d'attribut.
- `label` est le texte présenté à la personne qui utilise MyShop.
- Les codes `value` doivent être uniques dans une même liste.
- Le libellé peut évoluer sans modifier le code technique, sous réserve de la politique de versionnement.

La base impose que `options` soit un tableau JSONB non vide pour les types de sélection et `NULL` pour les autres types. La vérification de la structure de chaque élément (`value` et `label` textuels et non vides) et de l'unicité des codes `value` est réalisée par le modèle Laravel `AttributeTemplate`.

### 3.5 Unités normalisées — colonne `unit_code`

Une caractéristique de type `measurement` doit posséder une unité de référence non vide. Les unités utilisées par la configuration capillaire initiale sont :

| Code | Unité | Utilisation |
|---|---|---|
| `in` | Pouce | Longueur de mèches ou d'extensions. |
| `g` | Gramme | Poids net. |
| `ml` | Millilitre | Volume de produit capillaire. |

Pour les autres types de données, `unit_code` doit être `NULL`. Ces règles sont protégées par un `CHECK` PostgreSQL.

Les futures valeurs de mesure devront être enregistrées dans l'unité de référence de la caractéristique. La conversion depuis une autre unité éventuelle sera traitée par la couche applicative au moment de la saisie.

### 3.6 Contraintes et index

1. Clé primaire : `id`.
2. Clé étrangère `business_domain_version_id → business_domain_versions.id`, avec suppression restreinte.
3. Unicité du code dans une version : `UNIQUE (business_domain_version_id, code)`.
4. Contrainte `UNIQUE (id, business_domain_version_id)` pour permettre les références composites depuis la table d'association.
5. `CHECK` limitant `data_type` aux sept valeurs documentées.
6. `CHECK` imposant une unité non vide pour `measurement` et `NULL` pour les autres types.
7. `CHECK` imposant un tableau JSONB non vide pour les types de sélection et `NULL` pour les autres types.
8. Index `(business_domain_version_id, is_active)` pour filtrer les caractéristiques actives d'une version.

Le contrôle de la forme de chaque option JSONB et l'immuabilité après publication sont assurés par le modèle Laravel. La migration ne crée pas de trigger PostgreSQL pour ces règles applicatives.

## 4. Table `category_attribute_templates`

### 4.1 Responsabilité

Associe une caractéristique modèle à une catégorie finale d'une version du domaine.

La définition de la caractéristique reste centralisée dans `attribute_templates`. Cette table de liaison évite de dupliquer une même définition lorsqu'elle est utilisée dans plusieurs catégories.

Elle porte également les règles propres à l'association :

- la portée de la valeur (`product` ou `variant`) ;
- le caractère obligatoire ou facultatif ;
- l'ordre d'affichage dans le formulaire.

### 4.2 Dictionnaire des champs

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `id` | `BIGINT` | Non | Généré | Identifiant technique. |
| `business_domain_version_id` | `BIGINT` | Non | — | Version de configuration concernée. |
| `category_template_id` | `BIGINT` | Non | — | Catégorie finale qui reçoit la caractéristique. |
| `attribute_template_id` | `BIGINT` | Non | — | Définition de caractéristique associée. |
| `value_scope` | `VARCHAR(20)` | Non | `product` côté modèle Eloquent | `product` ou `variant`. |
| `is_required` | `BOOLEAN` | Non | `FALSE` | Indique si la saisie est obligatoire pour cette catégorie. |
| `sort_order` | `INTEGER` | Non | `0` | Ordre d'affichage dans le formulaire. |
| `created_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de création. |
| `updated_at` | `TIMESTAMPTZ` | Oui | `NULL` | Dernière modification. |

La migration ne définit pas de valeur par défaut SQL pour `value_scope`; la valeur par défaut `product` est définie dans le modèle Eloquent. Les seeders précisent explicitement la portée de chaque association.

### 4.3 Relations et contraintes

1. Clé primaire : `id`.
2. Clé étrangère `business_domain_version_id → business_domain_versions.id`, avec suppression restreinte.
3. Clé étrangère composite `(category_template_id, business_domain_version_id) → category_templates (id, business_domain_version_id)`.
4. Clé étrangère composite `(attribute_template_id, business_domain_version_id) → attribute_templates (id, business_domain_version_id)`.
5. Unicité de l'association : `UNIQUE (category_template_id, attribute_template_id)`.
6. Contrainte `UNIQUE (id, business_domain_version_id)`.
7. `CHECK (value_scope IN ('product', 'variant'))`.
8. Index `(category_template_id, sort_order)` pour charger les caractéristiques d'une catégorie dans l'ordre d'affichage.
9. Index `(attribute_template_id)` pour retrouver les associations d'une caractéristique.

Les deux clés étrangères composites sont essentielles : elles interdisent d'associer une catégorie d'une version à une caractéristique provenant d'une autre version, même si les deux identifiants existent séparément.

### 4.4 Règles applicatives complémentaires

La base garantit la cohérence des références et des portées autorisées. Le modèle Laravel `CategoryAttributeTemplate` vérifie également que :

- la catégorie ciblée est sélectionnable (`is_assignable = TRUE`) ;
- la catégorie, la caractéristique et l'association appartiennent à la version indiquée ;
- l'association n'est pas créée ou modifiée lorsque la version n'est plus en brouillon.

Les familles racines (par exemple « Mèches et extensions ») ne reçoivent donc pas directement de caractéristiques. Seules les catégories finales sont associées.

## 5. Portée et caractère obligatoire des valeurs

### 5.1 Portée `product`

La valeur décrit la fiche produit dans son ensemble et est commune à ses variantes, sauf si une nouvelle règle métier versionnée prévoit autre chose.

Exemple : la nature de la fibre d'une référence de mèches X-Pression reste portée par le produit général.

### 5.2 Portée `variant`

La valeur décrit une configuration commercialisée séparément. Elle peut donc varier d'une variante à l'autre pour une même fiche produit.

Exemple : une référence X-Pression pouvant être commercialisée en plusieurs textures possède une valeur `texture_style` propre à chaque variante.

### 5.3 Caractère obligatoire

`is_required` détermine si la valeur doit être demandée pour l'association catégorie-caractéristique considérée. Il ne rend pas la colonne obligatoire dans `attribute_templates` : il s'agit d'une règle de formulaire qui sera appliquée lors de la création ou de la modification des produits et variantes.

Les caractéristiques sont facultatives par défaut dans la configuration initiale, à l'exception de `fiber_nature` pour les quatre catégories de mèches, extensions et postiches. L'option `unconfirmed` permet de satisfaire cette exigence sans inventer la composition lorsque celle-ci est inconnue.

## 6. Immutabilité et versionnement

Les définitions et leurs associations peuvent être créées ou modifiées tant que la version du domaine est en brouillon (`draft`).

Lorsqu'une version passe à `published` ou `deprecated`, les catégories, les définitions de caractéristiques et les associations de cette version sont figées au niveau applicatif. Toute évolution officielle doit être réalisée dans une nouvelle version brouillon du domaine.

Les protections d'immuabilité sont implémentées dans les modèles Eloquent. Les migrations de cette tranche ne créent pas de trigger PostgreSQL interdisant les modifications SQL directes.

## 7. Configuration initiale du domaine capillaire

La première configuration `haircare` 1.0.0 contient :

- 15 définitions de caractéristiques ;
- 16 catégories finales sélectionnables (issues des 7 familles de catégories de la première tranche) ;
- 87 associations catégorie-caractéristique.

La répartition métier détaillée est conservée dans [haircare-attributes.md](../requirements/catalogue/domains/haircare-attributes.md). Deux décisions de portée sont explicitement retenues :

- `fiber_nature` est portée par le produit (`product`) et est obligatoire pour les quatre catégories de mèches/extensions ; la valeur `unconfirmed` est disponible ;
- `texture_style` est portée par la variante (`variant`) dans ces quatre catégories, car une même référence peut être vendue dans plusieurs textures ou styles.

Le poids net (`net_weight`) est une mesure facultative en grammes (`g`). Il est notamment disponible au niveau variante pour les catégories « Laques et fixateurs » et « Sprays de brillance et glossifiants ».

## 8. Critères d'acceptation de la deuxième tranche

- Deux migrations additives créent `attribute_templates` et `category_attribute_templates` sans modifier les trois premières tables métier.
- Les sept types de données autorisés sont acceptés et les autres rejetés.
- Une mesure possède une unité non vide ; les autres types n'en possèdent pas.
- Seuls les types de sélection possèdent un tableau JSONB non vide.
- Le code d'une caractéristique est unique dans une version.
- Une caractéristique peut être réutilisée dans plusieurs catégories.
- Une catégorie et une caractéristique associées appartiennent nécessairement à la même version.
- Une catégorie ne peut pas recevoir deux fois la même caractéristique.
- Une association utilise uniquement `product` ou `variant`.
- Seules les catégories finales sélectionnables peuvent recevoir des caractéristiques.
- Les définitions et associations d'une version publiée ou dépréciée sont immuables au niveau applicatif.
- Le seeder capillaire est idempotent et ne modifie pas une version publiée ou dépréciée.
- Le jeu initial contient 15 définitions, 87 associations et 16 catégories finales.
- `fiber_nature` est de portée `product`, obligatoire, sur les quatre catégories d'extensions ; `texture_style` est de portée `variant` sur ces mêmes catégories.

## 9. Hors périmètre

Cette deuxième tranche ne crée pas :

- `product_attribute_values` et `variant_attribute_values` ;
- les tables `products` et `product_variants` ;
- les compositions de paquets, par exemple `4 x 44''` ou `6 + 1 Skin` ;
- les boutiques, utilisateurs de boutique ou catégories personnalisées de boutique ;
- les images, stocks, achats, ventes, inventaires ou fournisseurs ;
- la synchronisation ou la publication vers myShop Online.

Les valeurs réelles des caractéristiques et les règles de validation des formulaires seront conçues avec les tables produit et variante dans une tranche ultérieure.
