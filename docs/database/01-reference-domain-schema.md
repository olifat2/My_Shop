# Référentiel des domaines et catégories

- **Projet :** MyShop 2.0
- **Version :** 1.0
- **Statut :** Référence de conception de la première tranche métier, implémentée localement
- **Périmètre :** `business_domains`, `business_domain_versions`, `category_templates`
- **SGBD cible :** PostgreSQL

> Ce document décrit le schéma de référence des trois premières tables métier. Cette première tranche a été intégrée et exécutée localement sur PostgreSQL. Les migrations Laravel initiales (authentification, cache et files de travaux) sont distinctes de cette tranche métier.

## 1. Objectif et place dans l'architecture

MyShop maintient un référentiel de domaines d'activité. Chaque domaine possède des versions de configuration. Une version regroupe les catégories modèles et, dans une tranche ultérieure, les caractéristiques applicables à ce domaine.

Une boutique sera rattachée à une **version précise** du domaine, et non simplement au domaine abstrait. Cela permet à MyShop de publier une nouvelle configuration sans modifier silencieusement celle utilisée par les boutiques déjà créées.

La première configuration prévue est le domaine **Mèches et produits capillaires**.

| Table                        | Rôle                                                     |
| ---------------------------- | --------------------------------------------------------- |
| `business_domains`         | Référentiel des domaines administrés par MyShop.       |
| `business_domain_versions` | Versions successives de la configuration d'un domaine.    |
| `category_templates`       | Catégories modèles appartenant à une version précise. |

Les caractéristiques modèles (`attribute_templates`) et leur association aux catégories (`category_attribute_templates`) font l’objet de la deuxième tranche, décrite dans [02-attribute-schema.md](02-attribute-schema.md). Les valeurs réellement saisies pour les produits et les variantes seront traitées dans une tranche ultérieure. Les catégories effectivement utilisées par une boutique seront stockées séparément dans `store_categories`.

## 2. Conventions générales

- Tables au pluriel, noms physiques en `snake_case`.
- Clés primaires `BIGINT` générées (`$table->id()` dans Laravel).
- Clés étrangères nommées `<entite>_id`.
- Dates avec fuseau horaire PostgreSQL : `TIMESTAMPTZ`.
- Codes techniques stables en minuscules `snake_case` (ex. `haircare`, `crochet_braids`).
- Slugs lisibles en minuscules avec tirets (ex. `fibres-et-meches-a-tresser`).
- Suppression référentielle restrictive (`ON DELETE RESTRICT`) par défaut.
- Horodatages Laravel `created_at` et `updated_at` sur les trois tables.

## 3. Table `business_domains`

### 3.1 Responsabilité

Représente un domaine d'activité administré par MyShop. Elle ne contient ni les catégories ni les caractéristiques : celles-ci appartiennent à une version du domaine.

Exemple : le domaine « Mèches et produits capillaires » possède le code `haircare`.

### 3.2 Dictionnaire des champs

| Champ           | Type PostgreSQL  | Null | Défaut   | Description                                                 |
| --------------- | ---------------- | ---: | --------- | ----------------------------------------------------------- |
| `id`          | `BIGINT`       |  Non | Généré | Identifiant technique.                                      |
| `code`        | `VARCHAR(50)`  |  Non | —        | Code stable et unique, ex. `haircare`.                    |
| `name`        | `VARCHAR(150)` |  Non | —        | Nom affiché du domaine.                                    |
| `description` | `TEXT`         |  Oui | `NULL`  | Présentation facultative.                                  |
| `is_active`   | `BOOLEAN`      |  Non | `TRUE`  | Indique si le domaine est proposé aux nouvelles boutiques. |
| `created_at`  | `TIMESTAMPTZ`  |  Oui | `NULL`  | Date de création.                                          |
| `updated_at`  | `TIMESTAMPTZ`  |  Oui | `NULL`  | Dernière modification.                                     |

### 3.3 Contraintes et règles

- Clé primaire : `id`.
- Unicité : `UNIQUE (code)`.
- Le code ne change pas lorsqu'on renomme le domaine dans l'interface.
- Le nom n'a pas besoin d'être unique.
- La désactivation utilise `is_active = FALSE`, sans supprimer le domaine ni ses versions.
- Un domaine inactif ne peut plus être choisi lors de la création d'une boutique. Sa désactivation ne doit pas invalider les boutiques déjà rattachées à une de ses versions.

## 4. Table `business_domain_versions`

### 4.1 Responsabilité

Représente une version déterminée de la configuration d'un domaine. Elle permet de figer les catégories modèles et les futures caractéristiques proposées aux boutiques.

Exemple : le domaine `haircare` peut posséder les versions `1.0.0`, `1.1.0`, etc. La future table `stores` référencera directement `business_domain_version_id`.

### 4.2 Dictionnaire des champs

| Champ                         | Type PostgreSQL | Null | Défaut   | Description                                            |
| ----------------------------- | --------------- | ---: | --------- | ------------------------------------------------------ |
| `id`                        | `BIGINT`      |  Non | Généré | Identifiant technique.                                 |
| `business_domain_id`        | `BIGINT`      |  Non | —        | Domaine concerné.                                     |
| `version`                   | `VARCHAR(30)` |  Non | —        | Numéro de version, ex. `1.0.0`.                     |
| `status`                    | `VARCHAR(20)` |  Non | `draft` | `draft`, `published` ou `deprecated`.            |
| `is_default_for_new_stores` | `BOOLEAN`     |  Non | `FALSE` | Version proposée par défaut aux nouvelles boutiques. |
| `release_notes`             | `TEXT`        |  Oui | `NULL`  | Résumé des changements.                              |
| `published_at`              | `TIMESTAMPTZ` |  Oui | `NULL`  | Date de publication.                                   |
| `created_at`                | `TIMESTAMPTZ` |  Oui | `NULL`  | Date de création.                                     |
| `updated_at`                | `TIMESTAMPTZ` |  Oui | `NULL`  | Dernière modification.                                |

### 4.3 Contraintes et index

1. Clé primaire : `id`.
2. Clé étrangère `business_domain_id → business_domains.id`, avec suppression restreinte.
3. Unicité de la version dans son domaine : `UNIQUE (business_domain_id, version)`.
4. Le statut est limité à `draft`, `published` ou `deprecated` par un `CHECK`.
5. Cohérence de publication : `draft` implique `published_at IS NULL` ; les statuts `published` et `deprecated` impliquent `published_at IS NOT NULL`.
6. Une version ne peut être proposée par défaut que si elle est publiée.
7. Une seule version par domaine peut être marquée par défaut. Cela nécessite un **index unique partiel PostgreSQL** :

```sql
CREATE UNIQUE INDEX uq_domain_versions_one_default
    ON business_domain_versions (business_domain_id)
    WHERE is_default_for_new_stores = TRUE;
```

Cet index autorise plusieurs versions non sélectionnées par défaut, mais une seule version par domaine avec `is_default_for_new_stores = TRUE`.

### 4.4 Cycle de vie et versionnement

| État          | Signification                              | Utilisation                                                             |
| -------------- | ------------------------------------------ | ----------------------------------------------------------------------- |
| `draft`      | Version en préparation.                   | Non proposée aux nouvelles boutiques.                                  |
| `published`  | Configuration validée et disponible.      | Peut être sélectionnée par une boutique.                             |
| `deprecated` | Ancienne version qui n'est plus proposée. | Reste utilisable par les boutiques déjà rattachées à cette version. |

Transitions prévues : `draft → published → deprecated`. Une version publiée ne revient pas à l'état brouillon.

Le contenu d'une version publiée est **immuable** : ses catégories et ses futures caractéristiques ne sont pas modifiées directement. Toute évolution officielle passe par une nouvelle version brouillon, initialisée à partir de la précédente.

La publication renseigne `published_at`. Le changement de version par défaut s'effectue dans une transaction : l'ancienne version perd son marqueur et la nouvelle le reçoit.

La base garantit les valeurs autorisées, l'unicité et l'unicité du marqueur par défaut. Les transitions d'état, l'immuabilité du contenu publié et la vérification que le domaine est actif relèvent du service applicatif et de ses tests. Un trigger PostgreSQL pourra être envisagé ultérieurement si les modifications SQL directes doivent également être interdites.

## 5. Table `category_templates`

### 5.1 Responsabilité

Contient les catégories officielles proposées par MyShop pour une version déterminée d'un domaine.

La hiérarchie initiale est limitée à deux niveaux :

- le nœud racine peut représenter une famille ;
- ses enfants représentent les catégories sélectionnables par la boutique.

La catégorie parente et l'enfant doivent appartenir à la même version du domaine.

### 5.2 Dictionnaire des champs

| Champ                          | Type PostgreSQL  | Null | Défaut   | Description                                                                 |
| ------------------------------ | ---------------- | ---: | --------- | --------------------------------------------------------------------------- |
| `id`                         | `BIGINT`       |  Non | Généré | Identifiant technique.                                                      |
| `business_domain_version_id` | `BIGINT`       |  Non | —        | Version du domaine concernée.                                              |
| `parent_id`                  | `BIGINT`       |  Oui | `NULL`  | Catégorie parente ; `NULL` pour une racine.                              |
| `code`                       | `VARCHAR(60)`  |  Non | —        | Code technique stable dans la version.                                      |
| `name`                       | `VARCHAR(150)` |  Non | —        | Libellé affiché.                                                          |
| `slug`                       | `VARCHAR(160)` |  Non | —        | Identifiant lisible unique dans la version.                                 |
| `description`                | `TEXT`         |  Oui | `NULL`  | Description facultative.                                                    |
| `sort_order`                 | `INTEGER`      |  Non | `0`     | Ordre d'affichage.                                                          |
| `is_assignable`              | `BOOLEAN`      |  Non | `FALSE` | Indique si un produit peut être directement classé dans cette catégorie. |
| `is_active`                  | `BOOLEAN`      |  Non | `TRUE`  | Catégorie proposée dans cette version.                                    |
| `created_at`                 | `TIMESTAMPTZ`  |  Oui | `NULL`  | Date de création.                                                          |
| `updated_at`                 | `TIMESTAMPTZ`  |  Oui | `NULL`  | Dernière modification.                                                     |

### 5.3 Contraintes et index

1. Clé primaire : `id`.
2. Clé étrangère `business_domain_version_id → business_domain_versions.id`, avec suppression restreinte.
3. Codes uniques dans une version : `UNIQUE (business_domain_version_id, code)`.
4. Slugs uniques dans une version : `UNIQUE (business_domain_version_id, slug)`.
5. Contrainte `UNIQUE (id, business_domain_version_id)` pour servir de cible à la clé étrangère composite autoréférencée.
6. La clé étrangère composite `(parent_id, business_domain_version_id)` référence `(id, business_domain_version_id)` dans la même table. Elle empêche une catégorie d'avoir comme parent une catégorie issue d'une autre version.
7. Un `CHECK` interdit qu'une catégorie soit son propre parent.
8. Index conseillé : `(business_domain_version_id, parent_id, sort_order)` pour charger les catégories dans l'ordre d'affichage.

Forme relationnelle de la contrainte parent/enfant :

```sql
UNIQUE (id, business_domain_version_id),

FOREIGN KEY (parent_id, business_domain_version_id)
    REFERENCES category_templates (id, business_domain_version_id)
    ON DELETE RESTRICT
```

La syntaxe illustre les contraintes à obtenir ; les noms définitifs seront fixés dans les migrations Laravel.

### 5.4 Règles hiérarchiques

- `parent_id IS NULL` désigne une catégorie racine.
- Une catégorie enfant doit avoir pour parent une catégorie racine.
- Une catégorie de niveau 2 ne peut pas recevoir elle-même d'enfant.
- Les familles non sélectionnables ont `is_assignable = FALSE`.
- Les catégories finales proposées pour classer les produits ont normalement `is_assignable = TRUE`.
- Une catégorie inactive n'est pas proposée lors de la création d'un produit.

La clé étrangère composite garantit que parent et enfant appartiennent à la même version. La profondeur maximale et la cohérence entre `is_assignable` et la présence d'enfants dépendent de plusieurs lignes : ces règles seront vérifiées par le service applicatif et ses tests.

Le `code` est l'identifiant technique utilisé par les seeders et le code applicatif ; il ne dépend pas du libellé affiché. Le `slug` sert principalement à l'interface et à la navigation. Une catégorie publiée n'est pas renommée ou déplacée dans la version existante : une modification passe par une nouvelle version du domaine.

## 6. Relations entre les trois tables

```mermaid
erDiagram
    BUSINESS_DOMAINS ||--o{ BUSINESS_DOMAIN_VERSIONS : possede
    BUSINESS_DOMAIN_VERSIONS ||--o{ CATEGORY_TEMPLATES : configure
    CATEGORY_TEMPLATES o|--o{ CATEGORY_TEMPLATES : parent_enfant
```

- Un domaine peut posséder plusieurs versions.
- Une version appartient à un seul domaine.
- Une version peut proposer plusieurs catégories modèles.
- Une catégorie appartient à une seule version.
- Une catégorie peut avoir zéro ou plusieurs enfants, dans la limite de profondeur définie.

Dans les futures tables, `stores.business_domain_version_id` référencera directement `business_domain_versions.id`. Il n'y aura donc pas de relation directe entre `business_domains` et `stores` dans le modèle logique : la version choisie détermine la configuration utilisée par la boutique.

## 7. Données initiales prévues

Le premier seeder métier créera :

1. le domaine `haircare` (« Mèches et produits capillaires ») ;
2. sa première version (`1.0.0`), initialement préparée en brouillon ;
3. les catégories modèles de cette version, selon la configuration décrite dans [haircare.md](../requirements/catalogue/domains/haircare.md).

La publication de la version et sa désignation comme version par défaut interviendront après vérification de ses catégories. Les seeders doivent être idempotents : les exécuter à nouveau ne crée pas de doublons et n'écrase pas une configuration déjà publiée.

## 8. Politique de suppression

- Un domaine référencé par des versions n'est pas supprimé physiquement.
- Une version référencée par des catégories ou des boutiques n'est pas supprimée physiquement.
- Une catégorie parent avec des enfants n'est pas supprimée tant que ceux-ci existent.
- La désactivation et la dépréciation sont préférées à la suppression.
- Les clés étrangères utilisent `RESTRICT` pour éviter les suppressions en cascade involontaires.
- La suppression contrôlée d'une version brouillon non utilisée pourra être prévue par un service dédié, après vérification de l'absence de références.

## 9. Critères d'acceptation de la première implémentation

- Trois migrations créent les tables, champs, contraintes et index décrits.
- Les modèles Eloquent `BusinessDomain`, `BusinessDomainVersion` et `CategoryTemplate` portent les relations attendues.
- Les relations domaine → versions, version → catégories et catégorie → parent/enfants sont testées.
- Deux versions identiques d'un même domaine ne peuvent pas être enregistrées.
- Deux versions par défaut pour un même domaine ne peuvent pas coexister.
- Une catégorie ne peut pas référencer un parent appartenant à une autre version.
- La profondeur maximale et la sélectionnabilité des catégories sont testées au niveau applicatif.
- Le seeder du domaine capillaire peut être exécuté plusieurs fois sans doublon.
- Les migrations Laravel existantes ne sont ni supprimées ni réinitialisées.

Aucune table de boutique, produit, variante, attribut, composition, image ou stock n'est créée dans cette première tranche.

## 10. Hors périmètre

- `stores`, `store_users` et `store_categories` ;
- `attribute_templates` et `category_attribute_templates` ;
- produits, variantes, valeurs d'attributs, compositions et images ;
- stock, achats, ventes, inventaires et fournisseurs ;
- synchronisation ou publication vers myShop Online.
