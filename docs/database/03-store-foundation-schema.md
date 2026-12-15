# Fondation des boutiques — schéma proposé

- **Projet :** MyShop 2.0
- **Version du document :** 0.4
- **Statut :** Implémentée et validée localement ; migrations exécutées et 23 tests de `StoreFoundationTest` réussis sur PostgreSQL (confirmation utilisateur)
- **Périmètre :** `stores`, `store_users`, `store_categories`
- **SGBD cible :** PostgreSQL
- **Dépendances :** `users`, `business_domain_versions`, `business_domains`, `category_templates`
- **Migrations Laravel intégrées :**
  - `2026_12_15_135419_create_stores_table.php`
  - `2026_12_15_135426_create_store_categories_table.php`
  - `2026_12_15_135434_create_store_users_table.php`

> Cette conception est matérialisée par les migrations, modèles, service transactionnel, Policies et tests présents dans la branche `feature/business-domain-foundation`. Les migrations ont été exécutées localement sur PostgreSQL et les 23 tests de `StoreFoundationTest` ont été confirmés comme réussis. Les migrations Laravel restent la source de vérité du schéma déployé.

## 1. Objectif et place dans l'architecture

Cette tranche introduit les boutiques et les règles d'appartenance multi-boutique. Elle prépare le catalogue sans créer encore les produits, les variantes, les valeurs de caractéristiques, les compositions, les images ou les stocks.

Chaque boutique est rattachée à une **version précise** d'un domaine métier au moyen de `business_domain_version_id`. Elle ne référence pas directement `business_domains` : la version choisie détermine le référentiel de catégories et de caractéristiques applicable.

Les comptes restent indépendants des boutiques dans `users`. L'appartenance d'un utilisateur et son rôle au sein d'une boutique sont gérés par `store_users`. Un utilisateur peut donc être rattaché à plusieurs boutiques. En V1, chaque boutique possède une seule gérante : la propriétaire, qui assure aussi la gestion quotidienne et les ventes. Aucun rôle `owner` distinct ni rôle `staff` n'est introduit à ce stade.

Les catégories modèles de MyShop (`category_templates`) et les catégories propres à chaque boutique (`store_categories`) sont deux niveaux distincts. La boutique reçoit ses propres lignes locales, initialisées à partir des catégories proposées par MyShop pour la version de domaine choisie.

| Table | Responsabilité |
|---|---|
| `stores` | Identité d'une boutique et version du domaine métier utilisée. |
| `store_users` | Membres d'une boutique, rôle local et état de l'appartenance. |
| `store_categories` | Copie locale des catégories proposées par MyShop, avec une structure permettant une personnalisation future. |

## 2. Principes de conception

1. **Version de domaine figée :** une boutique référence une seule version précise de domaine. Une évolution de version ne modifie pas silencieusement les boutiques existantes.
2. **Identité utilisateur indépendante :** aucun `store_id` n'est ajouté à `users`. La relation passe par `store_users`.
3. **Rôle local :** le rôle d'un utilisateur est défini par son appartenance à une boutique, pas globalement sur son compte.
4. **Catégories locales initialisées par MyShop :** lors de la création d'une boutique, le système copie dans `store_categories` l'ensemble des catégories modèles actives de la version retenue, en préservant leur hiérarchie.
5. **Pas de personnalisation utilisateur en V1 :** dans cette tranche, les utilisateurs ne peuvent ni créer, ni renommer, ni déplacer, ni réordonner, ni désactiver, ni supprimer les catégories de leur boutique. Les catégories proposées par MyShop constituent le jeu disponible.
6. **Évolution anticipée :** `store_categories` conserve la référence à la catégorie modèle d'origine. `category_template_id` est nullable dans le schéma afin de permettre ultérieurement des catégories personnalisées sans modèle source. En V1, le service applicatif exige toutefois une catégorie modèle et interdit les catégories sans source.
7. **Isolation référentielle :** les clés étrangères composites empêchent les rattachements accidentels entre boutiques, versions de domaine ou catégories appartenant à un autre contexte.
8. **Suppression restrictive :** `ON DELETE RESTRICT` est privilégié pour préserver l'historique et éviter les suppressions en cascade involontaires.
9. **Horodatages :** les trois tables utilisent `created_at` et `updated_at` en `TIMESTAMPTZ` (`$table->timestampsTz()`).

## 3. Table `stores`

### 3.1 Responsabilité

Représente une boutique gérée dans MyShop. Elle contient son identité minimale et la version du domaine métier utilisée. L’appartenance de la gérante est enregistrée séparément dans `store_users`.

### 3.2 Dictionnaire des champs proposé

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `id` | `BIGINT` | Non | Généré | Identifiant technique. |
| `business_domain_version_id` | `BIGINT` | Non | — | Version précise du domaine utilisée par la boutique. |
| `name` | `VARCHAR(150)` | Non | — | Nom affiché de la boutique. |
| `slug` | `VARCHAR(160)` | Non | — | Identifiant lisible utilisé notamment dans les URL et interfaces. |
| `description` | `TEXT` | Oui | `NULL` | Présentation facultative. |
| `is_active` | `BOOLEAN` | Non | `TRUE` | Indique si la boutique est active dans MyShop. |
| `created_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de création. |
| `updated_at` | `TIMESTAMPTZ` | Oui | `NULL` | Dernière modification. |

### 3.3 Contraintes et index proposés

1. Clé primaire : `id`.
2. Clé étrangère `business_domain_version_id → business_domain_versions.id`, avec suppression restreinte.
3. Contrainte `UNIQUE (id, business_domain_version_id)` pour servir de cible aux clés étrangères composites de `store_categories`.
4. Unicité globale confirmée : `UNIQUE (slug)`, afin qu'une boutique possède un identifiant lisible non ambigu sur toute la plateforme.
5. Index sur `business_domain_version_id` pour retrouver les boutiques utilisant une version de domaine.
6. Index sur `is_active` si les listes de boutiques filtrent fréquemment cet état.

Le nom affiché (`name`) n'a pas besoin d'être unique. Le `slug` est unique à l'échelle de toute la plateforme, indépendamment du propriétaire ou du domaine métier.

### 3.4 Règles applicatives

- La création d'une boutique est refusée si la version de domaine n'est pas `published`.
- Le domaine correspondant doit être actif au moment de la création.
- Une version devenue `deprecated` après la création reste associée à la boutique existante.
- La modification de `business_domain_version_id` est interdite par le parcours courant. Une future migration de boutique devra être un processus métier dédié et testé.
- La création de la boutique, l'enregistrement de l'appartenance `manager` de sa propriétaire et l'initialisation de ses catégories doivent être exécutés dans une même transaction.

Ces vérifications concernent plusieurs tables et relèvent du service applicatif ; elles ne sont pas toutes exprimables par un simple `CHECK` PostgreSQL.

## 4. Table `store_users`

> **Décision V1 :** la propriétaire est la gérante et la vendeuse. Le seul rôle autorisé est `manager`. Il n'y a ni `owner` séparé ni `staff` dans cette première version.

### 4.1 Responsabilité

Relie le compte de la propriétaire à sa boutique et définit son rôle local.

En V1, chaque boutique possède une seule appartenance active : celle de sa gérante-propriétaire. Cette personne gère la boutique, saisit les produits et enregistre les ventes. Il n'existe pas encore de personnel distinct. La structure de liaison est conservée afin de pouvoir accueillir ultérieurement d'autres membres et rôles, sans ajouter de `store_id` dans `users`.

### 4.2 Dictionnaire des champs proposé

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `id` | `BIGINT` | Non | Généré | Identifiant technique de l'appartenance. |
| `store_id` | `BIGINT` | Non | — | Boutique concernée. |
| `user_id` | `BIGINT` | Non | — | Compte de la plateforme concerné. |
| `role` | `VARCHAR(30)` | Non | — | Rôle de l'utilisateur dans cette boutique. |
| `is_active` | `BOOLEAN` | Non | `TRUE` | Indique si l'appartenance est active. |
| `created_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date d'ajout. |
| `updated_at` | `TIMESTAMPTZ` | Oui | `NULL` | Dernière modification. |

### 4.3 Rôle initial de la V1

| Code | Signification |
|---|---|
| `manager` | Gérante-propriétaire de la boutique. Elle gère la boutique, saisit les produits et effectue les opérations quotidiennes, notamment l'enregistrement des ventes. |

Il n'y a pas de rôle `owner` séparé : la propriétaire est aussi la gérante. Il n'y a pas non plus de rôle `staff`, car le fonctionnement initial correspond à une boutique simple sans personnel distinct.

La colonne `role` est conservée pour permettre une évolution ultérieure. Les rôles `staff`, ou une séparation future entre propriété et gestion, ne seront ajoutés que lorsqu'un besoin métier réel le justifiera.

Le rôle ne remplace pas le mécanisme d'autorisation : les accès sont appliqués au moyen des Policies Laravel, qui vérifient l'appartenance active à la boutique concernée.

### 4.4 Contraintes et index proposés

1. Clé primaire : `id`.
2. Clé étrangère `store_id → stores.id`, avec suppression restreinte.
3. Clé étrangère `user_id → users.id`, avec suppression restreinte.
4. Unicité de l'appartenance : `UNIQUE (store_id, user_id)`.
5. `CHECK (role IN ('manager'))` pour limiter les valeurs autorisées en V1. Une future introduction d'autres rôles nécessitera une migration qui élargira cette contrainte.
6. Index `(user_id, is_active)` pour retrouver les boutiques accessibles à une utilisatrice.
7. Index `(store_id, is_active, role)` pour retrouver la gérante active.
8. Index unique partiel sur `store_id` pour les lignes actives dont `role = 'manager'`, afin de garantir une seule gérante active par boutique en V1.

### 4.5 Règles applicatives

- La création d'une boutique crée l'appartenance de la propriétaire avec le rôle `manager`.
- Une boutique possède exactement une gérante active en V1. La contrainte d'unicité partielle empêche d'en enregistrer deux simultanément ; le service applicatif garantit qu'une boutique ne reste pas sans gérante active.
- La désactivation ou le retrait de la gérante ne peut se faire sans remplacement par une nouvelle gérante ou fermeture contrôlée de la boutique. Le remplacement est réalisé dans une transaction, en conservant l'unicité de la gérante active.
- Les Policies Laravel vérifient que l'utilisatrice authentifiée possède une appartenance active avec le rôle `manager` à la boutique ciblée.

La garantie « au moins une gérante active » concerne plusieurs lignes et relève du service transactionnel et de ses tests. L'index unique partiel garantit la règle complémentaire « au plus une gérante active ».

## 5. Table `store_categories`

### 5.1 Responsabilité

Contient les catégories propres à une boutique. En V1, ces lignes sont créées automatiquement par MyShop à partir du référentiel de la version de domaine de la boutique.

Chaque catégorie locale conserve une référence à sa catégorie modèle d'origine (`category_template_id`). La ligne locale porte également les informations nécessaires à l'affichage et à la hiérarchie de la boutique. Cela isole les boutiques du référentiel commun et prépare la personnalisation future.

### 5.2 Fonctionnement en V1

Lors de la création d'une boutique :

1. le service charge les catégories modèles actives de la version choisie ;
2. il crée une ligne `store_categories` pour chaque catégorie modèle retenue par la configuration ;
3. il copie les informations de présentation (code, nom, slug, description, ordre et caractère sélectionnable) ;
4. il reconstruit la hiérarchie locale en reliant chaque catégorie enfant à la ligne locale de son parent ;
5. toutes les catégories initialisées sont proposées selon la configuration de MyShop.

En V1, l'utilisateur ne peut pas choisir un sous-ensemble, renommer, modifier, déplacer, réordonner, désactiver, supprimer ou créer des catégories. Les lignes locales sont gérées par le service d'initialisation et restent en lecture seule pour les utilisateurs de la boutique.

La copie locale ne signifie pas que les catégories deviennent indépendantes du référentiel de version : `category_template_id` permet de retrouver leur origine. La version de domaine de la boutique reste figée.

### 5.3 Évolution future anticipée

Dans une version ultérieure, MyShop pourra autoriser les boutiques à personnaliser leurs catégories ou à en créer de nouvelles.

- Une catégorie issue de MyShop conservera `category_template_id` même si son libellé ou d'autres informations sont modifiés localement.
- Une catégorie créée par la boutique utilisera `category_template_id = NULL`.
- Les codes et slugs resteront uniques dans la boutique.
- La hiérarchie locale restera limitée initialement à deux niveaux, sauf évolution explicite de la règle.

Le schéma prévoit donc dès maintenant une colonne `category_template_id` nullable. **Cette nullabilité prépare une fonctionnalité future ; elle ne signifie pas que la création de catégories personnalisées est autorisée en V1.** Le service et les Policies V1 imposent une catégorie modèle d'origine.

### 5.4 Dictionnaire des champs proposé

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `id` | `BIGINT` | Non | Généré | Identifiant technique. |
| `store_id` | `BIGINT` | Non | — | Boutique propriétaire de la catégorie. |
| `business_domain_version_id` | `BIGINT` | Non | — | Version du domaine de la boutique ; répétée pour garantir les références composites. |
| `category_template_id` | `BIGINT` | Oui | `NULL` | Catégorie modèle d'origine ; nullable pour anticiper les futures catégories personnalisées. Obligatoire au niveau applicatif en V1. |
| `parent_id` | `BIGINT` | Oui | `NULL` | Catégorie parente locale ; `NULL` pour une racine. |
| `code` | `VARCHAR(60)` | Non | — | Code technique stable et unique dans la boutique. |
| `name` | `VARCHAR(150)` | Non | — | Libellé affiché dans cette boutique ; copié du modèle en V1. |
| `slug` | `VARCHAR(160)` | Non | — | Identifiant lisible unique dans la boutique ; copié du modèle en V1. |
| `description` | `TEXT` | Oui | `NULL` | Description copiée du modèle en V1. |
| `sort_order` | `INTEGER` | Non | `0` | Ordre d'affichage copié du modèle en V1. |
| `is_assignable` | `BOOLEAN` | Non | `FALSE` | Indique si un produit peut être directement classé dans cette catégorie ; copié du modèle en V1. |
| `is_active` | `BOOLEAN` | Non | `TRUE` | Indique si la catégorie est proposée ; initialisé à partir de l'état du modèle. Non modifiable par l'utilisateur en V1. |
| `created_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date de création. |
| `updated_at` | `TIMESTAMPTZ` | Oui | `NULL` | Dernière modification. |

### 5.5 Contraintes et index proposés

1. Clé primaire : `id`.
2. Clé étrangère composite `(store_id, business_domain_version_id) → stores (id, business_domain_version_id)`, avec suppression restreinte.
3. Clé étrangère composite `(category_template_id, business_domain_version_id) → category_templates (id, business_domain_version_id)`, avec suppression restreinte. Si `category_template_id` est `NULL`, PostgreSQL n'applique pas cette référence ; la création de ces lignes reste interdite en V1 par le service applicatif.
4. Contrainte `UNIQUE (id, store_id)` pour servir de cible à la clé étrangère parent/enfant.
5. Clé étrangère composite `(parent_id, store_id) → store_categories (id, store_id)`, avec suppression restreinte. Elle empêche une catégorie d'avoir un parent appartenant à une autre boutique.
6. Unicité du code : `UNIQUE (store_id, code)`.
7. Unicité du slug : `UNIQUE (store_id, slug)`.
8. Unicité du modèle source par boutique : `UNIQUE (store_id, category_template_id)`. PostgreSQL permet plusieurs valeurs `NULL`, ce qui laisse la place à plusieurs futures catégories personnalisées.
9. `CHECK (parent_id IS NULL OR parent_id <> id)`.
10. `CHECK (sort_order >= 0)`.
11. Index `(store_id, parent_id, sort_order)` pour charger l'arborescence d'une boutique.
12. Index `(store_id, is_active, is_assignable)` pour proposer les catégories de classement des produits.

Les références composites garantissent que la boutique et la version de domaine correspondent, que le modèle de catégorie appartient à la version de domaine de la boutique, et que le parent local appartient à la même boutique. La répétition de `business_domain_version_id` est volontaire.

### 5.6 Règles applicatives complémentaires

- En V1, chaque ligne locale est créée depuis un `category_template` actif de la version de domaine associée à la boutique.
- Une catégorie modèle ne peut être copiée qu'une seule fois dans une même boutique.
- Le service d'initialisation copie aussi les catégories parentes nécessaires et reconstruit la hiérarchie sans mélanger les identifiants globaux et locaux.
- Les catégories racines de regroupement ont normalement `is_assignable = FALSE` ; les catégories finales ont normalement `is_assignable = TRUE`.
- La profondeur maximale reste de deux niveaux, comme dans `category_templates` ; elle est vérifiée par le service et les tests.
- Les utilisateurs ne disposent pas en V1 d'opérations de création, modification, déplacement, désactivation ou suppression de catégories.
- La future création de catégorie personnalisée pourra utiliser `category_template_id = NULL`, après activation explicite de cette fonctionnalité et ajout des règles de validation correspondantes.
- Les catégories personnalisées et les caractéristiques personnalisées par boutique ne sont pas activées dans cette tranche.

## 6. Vue relationnelle

```mermaid
erDiagram
    BUSINESS_DOMAINS ||--o{ BUSINESS_DOMAIN_VERSIONS : possede
    BUSINESS_DOMAIN_VERSIONS ||--o{ STORES : configure
    STORES ||--o{ STORE_USERS : accueille
    USERS ||--o{ STORE_USERS : appartient
    STORES ||--o{ STORE_CATEGORIES : possede
    CATEGORY_TEMPLATES o|--o{ STORE_CATEGORIES : modele_source
    STORE_CATEGORIES o|--o{ STORE_CATEGORIES : parent_enfant
```

Une boutique utilise une version précise du domaine. En V1, elle possède une seule gérante active et un ensemble de catégories locales initialisées à partir des catégories modèles de cette version. La table `store_users` permettra d’ajouter d’autres membres dans une évolution ultérieure. Les relations de hiérarchie des catégories locales restent propres à la boutique.

## 7. Exemple fonctionnel

Une boutique « Élégance Hair » est créée à partir de `haircare` version `1.0.0`, une fois cette version publiée.

1. Le compte de la propriétaire est ajouté à `store_users` avec le rôle `manager`.
2. Le service copie les catégories modèles actives de `haircare` 1.0.0 dans `store_categories`.
3. La copie conserve les références `category_template_id` et reconstruit les familles parentes et leurs catégories enfants.
4. En V1, l'utilisateur voit les catégories fournies par MyShop et ne peut pas les modifier ni en créer d'autres.
5. Dans une version ultérieure, une catégorie locale pourra être adaptée ou créée sans modèle source, sans modifier le référentiel commun.
6. Les futures fiches produits seront rattachées à une catégorie locale de cette boutique et porteront elles aussi `store_id` pour garantir le cloisonnement des données.

## 8. Services applicatifs prévus

Les opérations touchant plusieurs tables seront portées par des services transactionnels :

- création de boutique, enregistrement de l’appartenance `manager` de la propriétaire et initialisation de toutes ses catégories ;
- vérification que la version choisie est publiée et que le domaine est actif ;
- contrôle de l’appartenance active de la gérante avant chaque opération sur la boutique ;
- résolution des catégories modèles et copie de leur hiérarchie dans `store_categories`.

Les Policies Laravel contrôleront les accès aux ressources de chaque boutique. En V1, elles interdiront aux utilisateurs de modifier les catégories locales. Les requêtes du futur catalogue devront toujours être limitées à la boutique autorisée. Un éventuel Row-Level Security PostgreSQL pourra être étudié ultérieurement ; il n'est pas inclus dans cette fondation.

## 9. Critères d'acceptation de cette tranche

- Trois migrations additives créent `stores`, `store_users` et `store_categories`.
- Une boutique référence une version de domaine existante et publiée au moment de sa création via le service applicatif.
- Deux boutiques peuvent utiliser la même version de domaine.
- La propriétaire est ajoutée à `store_users` avec le rôle `manager`.
- En V1, une boutique possède une seule gérante active ; aucun rôle `owner` distinct ni rôle `staff` n'est autorisé.
- Un doublon `(store_id, user_id)` est refusé.
- Toute valeur de rôle autre que `manager` est refusée en V1.
- La création de boutique, de l’appartenance `manager` de la propriétaire et des catégories locales est atomique.
- La création des catégories locales copie les catégories modèles actives de la version choisie et reconstruit correctement les parents/enfants.
- En V1, une boutique ne reçoit pas de catégories personnalisées et un utilisateur ne peut pas modifier les catégories proposées.
- Une catégorie locale ne peut pas être liée à une boutique et à une version de domaine incohérentes.
- Une catégorie modèle d'une autre version ne peut pas être copiée dans la boutique.
- Une catégorie locale ne peut pas avoir un parent appartenant à une autre boutique.
- Une catégorie modèle ne peut être copiée deux fois dans une boutique.
- Les codes et slugs sont uniques dans une boutique.
- La profondeur maximale de deux niveaux est vérifiée au niveau applicatif.
- Les migrations et seeders existants ne sont ni réinitialisés ni modifiés de manière destructive.

## 10. Hors périmètre

Le rôle `manager` est conçu pour donner accès aux fonctions de gestion de la boutique, notamment la gestion du catalogue et, dans les tranches correspondantes, l’enregistrement des ventes. Cette tranche ne crée toutefois pas encore les tables ou workflows de produits, de ventes ou de stock.

- Catégories personnalisées par les utilisateurs (création, renommage, déplacement, désactivation, suppression) ;
- `products` et `product_variants` ;
- `product_attribute_values` et `variant_attribute_values` ;
- `product_variant_components` et la composition des paquets ;
- images et fichiers médias ;
- stocks, mouvements, achats, ventes, inventaires et fournisseurs ;
- invitations et workflow complet d'adhésion ;
- gestion d'une équipe, ajout de personnel et rôles autres que `manager` ;
- séparation entre propriétaire et gérant ;
- rôles et permissions entièrement personnalisables ;
- Row-Level Security PostgreSQL ;
- synchronisation ou publication vers myShop Online.

## 11. Décisions métier validées

Les décisions suivantes sont confirmées pour la V1 :

1. **Version de domaine :** chaque boutique référence une version précise de `business_domain_versions`.
2. **Comptes et appartenance :** `users` reste indépendant des boutiques ; l'appartenance passe par `store_users`.
3. **Rôle initial :** la propriétaire est l'unique gérante active et porte le rôle `manager`. Aucun rôle `owner` distinct ni rôle `staff` n'est introduit.
4. **Catégories :** MyShop fournit les catégories. À la création d'une boutique, les catégories de la version de domaine choisie sont initialisées dans `store_categories`, avec leurs familles parentes et leur hiérarchie.
5. **Personnalisation reportée :** en V1, les utilisateurs ne peuvent pas créer ni modifier les catégories. Le schéma anticipe une évolution future grâce à `category_template_id` nullable ; les catégories personnalisées ne sont pas autorisées par les services V1.
6. **Slug :** le `slug` des boutiques est unique à l'échelle de toute la plateforme (`UNIQUE (slug)`).
7. **Isolation :** les catégories locales appartiennent à une seule boutique ; les futures données de catalogue devront également être cloisonnées par `store_id`.
8. **Atomicité :** création de la boutique, appartenance `manager` de la propriétaire et initialisation des catégories dans une même transaction.

La conception métier de cette tranche est implémentée dans les migrations PostgreSQL, les modèles, le service applicatif transactionnel, les Policies et les tests de la branche `feature/business-domain-foundation`. Les migrations ont été exécutées localement et les 23 tests de `StoreFoundationTest` ont été confirmés comme réussis. Les règles qui dépendent de plusieurs lignes ou tables restent vérifiées par les services et leurs tests lorsqu'un simple `CHECK` ou une clé étrangère ne suffit pas.
