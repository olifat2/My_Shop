# Caractéristiques du domaine — Mèches et produits capillaires

- **Statut :** Répartition validée
- **Version de référence :** `haircare` 1.0.0
- **Propriétaire :** MyShop
- **Caractéristiques définies :** 15
- **Catégories finales configurées :** 16

## 1. Principes

La catégorie décrit le type de produit. Les caractéristiques décrivent ses propriétés. Une caractéristique peut être commune à plusieurs catégories, mais elle est définie une seule fois dans `attribute_templates` et associée aux catégories pertinentes par `category_attribute_templates`.

La portée est indiquée comme suit :

- **Produit** (`product`) : propriété commune à la fiche produit.
- **Variante** (`variant`) : propriété de l'unité commercialisée.

Les caractéristiques sont facultatives par défaut, à l'exception de la nature de la fibre pour les mèches, extensions et postiches, pour lesquelles l'option « Non confirmé » permet de signaler une information inconnue sans l'inventer.

## 2. Définitions des 15 caractéristiques

| Code | Libellé | Type | Unité / options principales |
|---|---|---|---|
| `fiber_nature` | Nature de la fibre | `single_select` | Cheveux humains, fibre synthétique, mélange, non confirmé |
| `packaging_claim` | Mention d'emballage | `text` | Texte libre reproduisant la mention affichée |
| `texture_style` | Texture / style | `single_select` | Body Wave, Loose Wave, Jerry Curl, Yaki, Kinky, Curly, Straight, Autre |
| `color_code` | Couleur / code couleur | `text` | Exemple : T1B/27# |
| `length` | Longueur | `measurement` | `in` (pouce) |
| `net_weight` | Poids net | `measurement` | `g` (gramme) |
| `accessory_material` | Matière de l'accessoire | `text` | Texte libre |
| `size_label` | Taille | `text` | Exemple : S, M, L, Universal |
| `pieces_per_pack` | Nombre de pièces par paquet | `integer` | Nombre entier |
| `target_hair_types` | Types de cheveux ciblés | `multi_select` | Naturels, défrisés, secs, abîmés, tous types |
| `application_area` | Zone d'application | `single_select` | Cheveux, cuir chevelu, cheveux et cuir chevelu, extensions |
| `advertised_benefits` | Bénéfices annoncés | `multi_select` | Hydratation, nutrition, brillance, fixation, anti-casse, fortifiant annoncé, lissage, définition des boucles |
| `volume` | Volume | `measurement` | `ml` (millilitre) |
| `relaxer_strength` | Force du défrisant | `single_select` | Mild, Regular, Super |
| `hold_strength` | Force de fixation | `single_select` | Légère, moyenne, forte, très forte |

Les bénéfices sont des allégations commerciales reprises avec prudence et ne sont pas présentés comme une preuve d'efficacité.

## 3. Association aux catégories finales

### 3.1 Mèches et extensions

| Catégorie | Caractéristiques associées |
|---|---|
| Mèches pour crochet | Nature de la fibre (Produit, obligatoire), mention d'emballage (Produit), texture/style (Variante), couleur (Variante), longueur (Variante), poids net (Variante) |
| Tissages sur trame | Nature de la fibre (Produit, obligatoire), mention d'emballage (Produit), texture/style (Variante), couleur (Variante), longueur (Variante), poids net (Variante) |
| Fibres et mèches à tresser | Nature de la fibre (Produit, obligatoire), mention d'emballage (Produit), texture/style (Variante), couleur (Variante), longueur (Variante), poids net (Variante), nombre de pièces par paquet (Variante) |
| Postiches | Nature de la fibre (Produit, obligatoire), mention d'emballage (Produit), texture/style (Variante), couleur (Variante), longueur (Variante), poids net (Variante) |

### 3.2 Accessoires capillaires

| Catégorie | Caractéristiques associées |
|---|---|
| Bonnets et filets | Matière de l'accessoire (Produit), couleur (Variante), taille (Variante), nombre de pièces par paquet (Variante) |
| Accessoires de coiffure et de pose | Matière de l'accessoire (Produit), couleur (Variante), taille (Variante), nombre de pièces par paquet (Variante) |

### 3.3 Produits capillaires

| Catégorie | Caractéristiques associées |
|---|---|
| Shampoings | Types de cheveux ciblés (Produit), zone d'application (Produit), bénéfices annoncés (Produit), volume (Variante), poids net (Variante) |
| Après-shampoings et conditionneurs | Types de cheveux ciblés (Produit), zone d'application (Produit), bénéfices annoncés (Produit), volume (Variante), poids net (Variante) |
| Crèmes nourrissantes et Hair Food | Types de cheveux ciblés (Produit), zone d'application (Produit), bénéfices annoncés (Produit), volume (Variante), poids net (Variante) |
| Huiles et sérums capillaires | Types de cheveux ciblés (Produit), zone d'application (Produit), bénéfices annoncés (Produit), volume (Variante), poids net (Variante) |
| Soins du cuir chevelu et fortifiants | Types de cheveux ciblés (Produit), zone d'application (Produit), bénéfices annoncés (Produit), volume (Variante), poids net (Variante) |
| Crèmes défrisantes / Relaxers | Types de cheveux ciblés (Produit), zone d'application (Produit), bénéfices annoncés (Produit), force du défrisant (Produit), volume (Variante), poids net (Variante) |
| Gels coiffants | Types de cheveux ciblés (Produit), zone d'application (Produit), bénéfices annoncés (Produit), force de fixation (Produit), volume (Variante), poids net (Variante) |
| Mousses coiffantes | Types de cheveux ciblés (Produit), zone d'application (Produit), bénéfices annoncés (Produit), force de fixation (Produit), volume (Variante), poids net (Variante) |
| Laques et fixateurs | Types de cheveux ciblés (Produit), zone d'application (Produit), bénéfices annoncés (Produit), force de fixation (Produit), volume (Variante), poids net (Variante) |
| Sprays de brillance et glossifiants | Types de cheveux ciblés (Produit), zone d'application (Produit), bénéfices annoncés (Produit), volume (Variante), poids net (Variante) |

Le poids net est facultatif. Il doit pouvoir être renseigné lorsqu'il est disponible sur l'emballage. Il est associé comme caractéristique de variante et utilise le gramme (`g`) comme unité de référence. Cela inclut explicitement les catégories « Laques et fixateurs » et « Sprays de brillance et glossifiants ».

## 4. Règles de portée

- La nature de la fibre décrit le produit général ; elle reste commune à ses variantes. Si elle n'est pas connue, utiliser « Non confirmé » plutôt que de la supposer.
- La texture / le style est porté par la variante, car une même référence (par exemple une mèche X-Pression) peut être commercialisée dans plusieurs textures. Chaque texture vendue séparément constitue une variante.
- La cible capillaire et la force du défrisant restent des caractéristiques du produit dans cette version du référentiel.
- Longueur, volume, poids net, couleur/taille commerciale et nombre de pièces décrivent l'unité vendue lorsque cela varie d'une variante à l'autre.
- Les mesures sont enregistrées ultérieurement dans leur unité de référence : longueur en `in`, poids en `g`, volume en `ml`.
- Une caractéristique facultative peut rester vide si l'emballage ne fournit pas l'information.
- Pour la matière, une mention comme « Natural » est conservée comme mention d'emballage et ne prouve pas à elle seule la composition.

## 5. Hors périmètre

Ce document définit les caractéristiques et leur association aux catégories. Les valeurs réelles saisies par la gérante, leurs validations au moment de la création d'un produit et leur stockage dans `product_attribute_values` et `variant_attribute_values` seront conçus dans une tranche ultérieure.
