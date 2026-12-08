# Catalogue — Conception technique

- **Projet :** MyShop 2.0
- **Version du document :** 1.0
- **Statut :** Conception métier validée comme base de travail ; schéma SQL à détailler
- **Périmètre :** Domaines, boutiques, catégories, caractéristiques, produits, variantes, compositions et images

## 1. Objectif de conception

Le catalogue doit être générique dans sa structure et spécialisé par configuration métier. Le noyau Laravel commun gère les mêmes concepts pour toutes les boutiques ; les domaines définis par MyShop déterminent les catégories modèles, les caractéristiques, les formulaires et les validations.

Le premier domaine implémenté est « Mèches et produits capillaires ».

## 2. Principes validés

1. Les domaines d'activité disponibles sont préparés et maintenus par MyShop.
2. Une boutique choisit un domaine disponible ; la création libre de domaine est reportée.
3. Chaque domaine fournit des modèles de catégories et de caractéristiques.
4. Une boutique adopte les catégories qui lui conviennent et peut en ajouter. Ses catégories restent propres à sa boutique.
5. Les caractéristiques initiales sont prédéfinies par MyShop et associées aux catégories pertinentes. Les caractéristiques personnalisées sont reportées.
6. Les catégories restent peu profondes : au maximum une famille et un niveau de catégorie/sous-catégorie dans la première version.
7. Produit, variante commercialisée et composition de conditionnement sont trois notions distinctes.
8. Le prix de vente et la référence d'une unité vendue sont portés par la variante.
9. Un produit simple possède une variante principale gérée automatiquement et masquée dans l'interface.
10. Les photos sont stockées dans le stockage de fichiers ; leurs métadonnées sont conservées en base.
11. Les quantités et mouvements de stock ne font pas partie du catalogue courant.

## 3. Modèle conceptuel proposé

### 3.1 Référentiel de domaine

**BusinessDomain**

Représente un domaine d'activité administré par MyShop.

Champs conceptuels : identifiant, nom, slug, description, statut.

**DomainCategoryTemplate**

Modèle de catégorie proposé par un domaine. Il peut être hiérarchisé sur deux niveaux.

Champs conceptuels : domaine, catégorie parente éventuelle, code, nom, description, ordre d'affichage, statut.

**DomainAttributeTemplate**

Définition système d'une caractéristique disponible dans un domaine.

Champs conceptuels : domaine, code stable, libellé, type de donnée, unité éventuelle, options autorisées, description, statut.

**DomainCategoryAttribute**

Association entre un modèle de catégorie et un modèle de caractéristique. Elle précise si le champ est obligatoire, son ordre d'affichage et son niveau d'application (produit ou variante).

### 3.2 Données propres à une boutique

**Store**

Représente une boutique et son domaine d'activité.

**StoreUser**

Association entre les utilisateurs et les boutiques, avec un rôle propre à la boutique. Les rôles détaillés relèvent de la conception de l'accès et de l'autorisation.

**StoreCategory**

Catégorie effectivement utilisée par une boutique. Elle peut provenir d'un modèle de domaine ou être créée localement.

Champs conceptuels : boutique, modèle source facultatif, parent facultatif, code local, nom, description, ordre, statut.

Une modification d'une catégorie de boutique ne modifie jamais le modèle officiel du domaine.

### 3.3 Catalogue

**Product**

Fiche générale d'un article appartenant à une boutique et à une catégorie de cette boutique.

Champs conceptuels : boutique, catégorie, nom, description, marque (libellé simple au départ), statut, horodatages.

**ProductVariant**

Unité commercialisable d'un produit.

Champs conceptuels : produit, référence/SKU facultatif, libellé facultatif, prix de vente, statut, indicateur de variante principale.

La devise relève de la boutique. Le coût d'achat et les données d'approvisionnement sont hors périmètre.

**ProductAttributeValue**

Valeur d'une caractéristique au niveau produit.

**ProductVariantAttributeValue**

Valeur d'une caractéristique au niveau variante, notamment pour les éléments qui différencient les variantes vendues séparément.

Les deux structures doivent référencer une définition de caractéristique autorisée pour le domaine et la catégorie concernés.

**VariantComponent**

Ligne de composition d'une variante. Elle décrit un composant du conditionnement, sa quantité et les caractéristiques pertinentes du composant.

Champs conceptuels : variante, type ou libellé du composant, quantité, longueur/valeur dimensionnelle éventuelle, unité et autres attributs structurés nécessaires.

**ProductImage**

Image associée à un produit et, facultativement, à une variante.

Champs conceptuels : produit, variante facultative, chemin, texte alternatif facultatif, ordre, indicateur d'image principale.

## 4. Règles de modélisation des produits capillaires

### 4.1 Longueurs

Les longueurs doivent être stockées comme des valeurs numériques avec une unité explicite. Pour les emballages observés, `11''` signifie 11 pouces : valeur `11`, unité `in`.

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

Le produit inscrit « Kaneklon/ Kanekalon » dans le classeur est classé dans la famille des fibres et mèches à tresser ; sa composition matérielle doit être renseignée selon l'information fiable portée par le conditionnement.

## 5. Types de données des caractéristiques

Le référentiel doit prendre en charge au minimum :

- texte court ;
- nombre entier ;
- nombre décimal ;
- booléen ;
- choix unique ;
- choix multiple lorsque nécessaire ;
- mesure numérique avec unité.

Les options de liste sont contrôlées par MyShop. Les unités sont normalisées. La représentation physique des valeurs (colonnes typées, JSONB contrôlé ou autre stratégie) sera décidée lors de la conception détaillée du schéma relationnel ; elle doit garantir validation et requêtabilité.

## 6. Proposition de relations

```mermaid
erDiagram
    BUSINESS_DOMAINS ||--o{ STORES : regroupe
    BUSINESS_DOMAINS ||--o{ DOMAIN_CATEGORY_TEMPLATES : propose
    BUSINESS_DOMAINS ||--o{ DOMAIN_ATTRIBUTE_TEMPLATES : definit
    DOMAIN_CATEGORY_TEMPLATES ||--o{ DOMAIN_CATEGORY_ATTRIBUTES : configure
    DOMAIN_ATTRIBUTE_TEMPLATES ||--o{ DOMAIN_CATEGORY_ATTRIBUTES : associe
    STORES ||--o{ STORE_CATEGORIES : organise
    STORES ||--o{ PRODUCTS : possede
    STORE_CATEGORIES ||--o{ PRODUCTS : classe
    PRODUCTS ||--|{ PRODUCT_VARIANTS : commercialise
    PRODUCTS ||--o{ PRODUCT_ATTRIBUTE_VALUES : decrit
    PRODUCT_VARIANTS ||--o{ PRODUCT_VARIANT_ATTRIBUTE_VALUES : decrit
    PRODUCT_VARIANTS ||--o{ VARIANT_COMPONENTS : compose
    PRODUCTS ||--o{ PRODUCT_IMAGES : illustre
```

Ce diagramme est conceptuel. Les contraintes SQL définitives, clés étrangères composites et règles d'unicité seront spécifiées dans le dictionnaire de données et les migrations.

## 7. Règles d'intégrité et d'isolation

- Un produit et sa catégorie doivent appartenir à la même boutique.
- Une boutique ne peut adopter que des modèles de catégories correspondant à son domaine.
- Une catégorie enfant doit appartenir à la même boutique que sa catégorie parente.
- Les associations catégorie-caractéristique doivent provenir de la configuration métier applicable.
- Une variante appartient à un seul produit.
- Les références commerciales doivent être uniques dans le périmètre retenu (à arbitrer : boutique ou boutique + produit).
- Un produit possède exactement une variante principale au minimum ; si des variantes supplémentaires existent, une seule est principale.
- Une image associée à une variante doit appartenir au même produit que cette variante.
- Les suppressions physiques ne doivent pas entraîner la perte involontaire de données de catalogue ; l'archivage est privilégié lorsque l'historique ou des relations existent.
- Toute requête applicative doit être scoppée à la boutique autorisée.

## 8. Hors périmètre

- Stock courant, emplacements, mouvements, approvisionnements, ventes et inventaires.
- Prix d'achat et coûts d'approvisionnement.
- Personnalisation des caractéristiques par les boutiques.
- Création libre de domaines d'activité.
- Synchronisation avec myShop Online et workflow de publication.
- Importation Excel/CSV du catalogue.

## 9. Points à trancher dans le schéma relationnel

1. Représentation physique des valeurs typées d'attributs et index de recherche.
2. Clés d'unicité des références/SKU.
3. Contraintes garantissant qu'un produit, sa catégorie, ses variantes et ses images appartiennent au même périmètre boutique.
4. Cardinalité et règles de validation de la variante principale.
5. Structure précise des composants de composition et de leurs mesures.
6. Stratégie d'évolution des modèles officiels lorsque MyShop fait évoluer les configurations métier.

Ces arbitrages doivent être réalisés avant les migrations métier.
